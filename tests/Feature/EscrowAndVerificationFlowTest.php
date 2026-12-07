<?php

namespace Tests\Feature;

use App\Enums\TaskPaymentStatus;
use App\Models\Business;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Models\TaskPayment;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Notifications\AccountVerificationStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EscrowAndVerificationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function makeUser(string $role, string $email, string $verificationStatus = 'approved'): User
    {
        $user = User::query()->create([
            'name' => ucfirst($role).' Test',
            'email' => $email,
            'role' => $role,
            'phone' => '0815'.rand(10000000, 99999999),
            'verification_status' => $verificationStatus,
            'password' => Hash::make('Password123!'),
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
            'verified_at' => $verificationStatus === 'approved' ? now() : null,
        ])->save();

        return $user;
    }

    public function test_worker_registration_saves_bank_payout_details(): void
    {
        Storage::fake('local');

        $doc = UploadedFile::fake()->create('ktp.pdf', 120, 'application/pdf');

        $this->post('/register', [
            'name' => 'Raka Mahendra',
            'email' => 'raka-bank@example.test',
            'phone' => '081234567899',
            'role' => 'worker',
            'identity_type' => 'ktp',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => 'Raka Mahendra',
            'verification_document' => $doc,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect();

        $user = User::query()->where('email', 'raka-bank@example.test')->firstOrFail();

        $this->assertDatabaseHas('worker_profiles', [
            'user_id' => $user->id,
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => 'Raka Mahendra',
        ]);
    }

    public function test_google_registration_saves_worker_bank_payout_details(): void
    {
        Storage::fake('local');

        $doc = UploadedFile::fake()->create('ktp-google.pdf', 120, 'application/pdf');

        $response = $this->withSession([
            'google_registration' => [
                'id' => 'google-uid-9988',
                'name' => 'Siti Google',
                'email' => 'siti-google@example.test',
            ],
        ])->post('/auth/google/complete', [
            'role' => 'worker',
            'phone' => '081299887766',
            'worker_identity_type' => 'ktp',
            'worker_identity_document' => $doc,
            'worker_address' => 'Jl. Merdeka No. 10, Bandung',
            'bank_name' => 'Mandiri',
            'account_number' => '987654321012',
            'account_holder_name' => 'Siti Google',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'siti-google@example.test')->firstOrFail();

        $this->assertDatabaseHas('worker_profiles', [
            'user_id' => $user->id,
            'bank_name' => 'Mandiri',
            'account_number' => '987654321012',
            'account_holder_name' => 'Siti Google',
        ]);
    }

    public function test_admin_verification_sends_email_notification_on_approve_and_reject(): void
    {
        Notification::fake();

        $admin = $this->makeUser('admin', 'admin-mail@example.test');
        $workerApproved = $this->makeUser('worker', 'worker-approve@example.test', 'pending');
        $workerRejected = $this->makeUser('worker', 'worker-reject@example.test', 'pending');

        DB::table('verification_documents')->insert([
            [
                'user_id' => $workerApproved->id,
                'document_type' => 'ktp',
                'disk' => 'local',
                'storage_path' => "verifications/{$workerApproved->id}/ktp.pdf",
                'original_name' => 'ktp.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 100,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $workerRejected->id,
                'document_type' => 'ktp',
                'disk' => 'local',
                'storage_path' => "verifications/{$workerRejected->id}/ktp.pdf",
                'original_name' => 'ktp.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 100,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($admin)
            ->post("/admin/verifications/{$workerApproved->id}/approve")
            ->assertRedirect();

        Notification::assertSentTo(
            $workerApproved,
            AccountVerificationStatusNotification::class,
            fn (AccountVerificationStatusNotification $notif): bool => $notif->status === 'approved'
        );

        $this->actingAs($admin)
            ->post("/admin/verifications/{$workerRejected->id}/reject", [
                'review_notes' => 'Foto KTP buram dan tidak terbaca.',
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            $workerRejected,
            AccountVerificationStatusNotification::class,
            fn (AccountVerificationStatusNotification $notif): bool => $notif->status === 'rejected'
                && $notif->reason === 'Foto KTP buram dan tidak terbaca.'
        );
    }

    public function test_escrow_payment_flow_with_five_percent_admin_fee_and_disbursement(): void
    {
        Storage::fake('public');

        $admin = $this->makeUser('admin', 'admin-escrow@example.test');
        $employer = $this->makeUser('employer', 'employer-escrow@example.test');
        $worker = $this->makeUser('worker', 'worker-escrow@example.test');

        WorkerProfile::query()->create([
            'user_id' => $worker->id,
            'identity_type' => 'ktp',
            'bank_name' => 'BRI',
            'account_number' => '112233445566',
            'account_holder_name' => 'Worker Escrow',
        ]);

        $business = Business::query()->create([
            'user_id' => $employer->id,
            'name' => 'UMKM Escrow Maju',
            'document_type' => 'nib',
            'category' => 'Logistik',
            'address' => 'Semarang',
        ]);

        $task = Task::query()->create([
            'business_id' => $business->id,
            'title' => 'Sortir Paket Gudang',
            'category' => 'Logistik',
            'status' => 'published',
            'description' => 'Menyortir paket kiriman harian.',
            'location_address' => 'Semarang',
            'latitude' => -6.9667,
            'longitude' => 110.4167,
            'worker_quota' => 1,
            'wage_amount' => 200000,
            'application_deadline' => now()->addDays(2),
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHours(4),
            'published_at' => now(),
        ]);

        $application = TaskApplication::query()->create([
            'task_id' => $task->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'schedule_confirmed' => true,
        ]);

        // 1. UMKM menyetujui kerja & mengunggah bukti transfer (200.000 + 5% 10.000 = 210.000)
        $employerProof = UploadedFile::fake()->create('transfer-umkm.pdf', 120, 'application/pdf');
        $this->actingAs($employer)
            ->post("/employer/tasks/{$task->id}/applications/{$application->id}/approve-work", [
                'transfer_proof' => $employerProof,
                'rating' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $payment = TaskPayment::query()->where('task_application_id', $application->id)->firstOrFail();
        $this->assertSame(200000, $payment->amount);
        $this->assertSame(10000, $payment->admin_fee);
        $this->assertSame(210000, $payment->total_paid_by_employer);
        $this->assertSame(TaskPaymentStatus::PendingAdminValidation->value, $payment->status);

        // Total pendapatan worker masih 0 sebelum diteruskan Admin
        $this->actingAs($worker)
            ->get('/worker/earnings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('availableEarnings', 0)
            );

        // 2. Admin memvalidasi dana masuk
        $this->actingAs($admin)
            ->patch("/admin/payments/{$payment->id}/validate")
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $payment->refresh();
        $this->assertSame(TaskPaymentStatus::ValidatedByAdmin->value, $payment->status);
        $this->assertSame($admin->id, $payment->validated_by);

        // 3. Admin meneruskan dana ke rekening Worker
        $adminProof = UploadedFile::fake()->create('disburse-worker.pdf', 120, 'application/pdf');
        $this->actingAs($admin)
            ->post("/admin/payments/{$payment->id}/disburse", [
                'disbursement_proof' => $adminProof,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $payment->refresh();
        $task->refresh();
        $this->assertSame(TaskPaymentStatus::Disbursed->value, $payment->status);
        $this->assertNotNull($payment->disbursed_at);
        $this->assertSame('completed', $task->status);

        // Total pendapatan worker kini 200.000 setelah status disbursed
        $this->actingAs($worker)
            ->get('/worker/earnings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('availableEarnings', 200000)
            );

        // Halaman Admin /admin/payments menampilkan total pendapatan biaya admin 10.000
        $this->actingAs($admin)
            ->get('/admin/payments')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/payments/index')
                ->where('stats.disbursedCount', 1)
                ->where('stats.totalAdminFeeRevenue', 10000)
            );
    }
}
