<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Business;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ActivityLogTest extends TestCase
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
            'name' => ucfirst($role).' Audit',
            'email' => $email,
            'role' => $role,
            'phone' => '0813'.rand(10000000, 99999999),
            'verification_status' => $verificationStatus,
            'password' => Hash::make('Password123!'),
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
            'verified_at' => $verificationStatus === 'approved' ? now() : null,
        ])->save();

        return $user;
    }

    public function test_admin_can_view_empty_and_real_activity_logs_page(): void
    {
        $admin = $this->makeUser('admin', 'admin-log@example.test');

        $this->actingAs($admin)
            ->get('/admin/logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/logs/index')
                ->where('stats.todayCount', 0)
                ->where('stats.sensitiveCount', 0)
                ->has('logs', 0)
            );
    }

    public function test_real_user_and_admin_actions_automatically_record_activity_logs(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = $this->makeUser('admin', 'admin-audit@example.test');
        $pendingWorker = $this->makeUser('worker', 'pending-worker@example.test', 'pending');
        $employer = $this->makeUser('employer', 'employer-audit@example.test');
        $worker = $this->makeUser('worker', 'active-worker@example.test');

        $business = Business::query()->create([
            'user_id' => $employer->id,
            'name' => 'UMKM Audit Jaya',
            'document_type' => 'nib',
            'category' => 'Kuliner',
            'address' => 'Bandung',
        ]);

        // 1. Admin memverifikasi akun pending
        DB::table('verification_documents')->insert([
            'user_id' => $pendingWorker->id,
            'document_type' => 'ktp',
            'disk' => 'local',
            'storage_path' => "verifications/{$pendingWorker->id}/ktp.pdf",
            'original_name' => 'ktp.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/verifications/{$pendingWorker->id}/approve")
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // 2. UMKM mengajukan tugas baru
        $this->actingAs($employer)
            ->post('/employer/tasks', [
                'action' => 'submit',
                'title' => 'Bantu Kemas Kue Kering',
                'category' => 'Kuliner',
                'description' => 'Mengemas kue kering ke dalam toples dengan rapi dan bersih.',
                'location_address' => 'Bandung',
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'attendance_radius_meters' => 100,
                'worker_quota' => 2,
                'wage_amount' => 100000,
                'application_deadline' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'starts_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'ends_at' => now()->addDays(3)->addHours(4)->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $task = Task::query()->where('business_id', $business->id)->firstOrFail();

        // 3. Admin menyetujui publikasi tugas
        $this->actingAs($admin)
            ->patch("/admin/tasks/{$task->id}/approve")
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // 4. Worker melamar tugas
        $this->actingAs($worker)
            ->post("/worker/tasks/{$task->id}/applications", [
                'applicant_note' => 'Saya berpengalaman dalam pengemasan produk kuliner.',
                'schedule_confirmed' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $application = TaskApplication::query()
            ->where('task_id', $task->id)
            ->where('worker_id', $worker->id)
            ->firstOrFail();

        // 5. UMKM menerima lamaran Worker
        $this->actingAs($employer)
            ->patch("/employer/tasks/{$task->id}/applications/{$application->id}/decision", [
                'decision' => 'accepted',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // 6. UMKM mengunggah bukti transfer pembayaran upah
        $transferProof = UploadedFile::fake()->create('transfer-umkm.pdf', 100, 'application/pdf');
        $this->actingAs($employer)
            ->post("/employer/applications/{$application->id}/mark-paid", [
                'transfer_proof' => $transferProof,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // 7. Worker mengajukan sengketa
        $evidence = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');
        $this->actingAs($worker)
            ->post("/worker/applications/{$application->id}/disputes", [
                'title' => 'Nominal upah',
                'priority' => 'high',
                'description' => 'Terdapat selisih nominal upah yang perlu ditinjau admin.',
                'evidence' => $evidence,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Pastikan seluruh aktivitas nyata tercatat dan tampil di /admin/logs
        $this->assertDatabaseHas('activity_logs', ['title' => 'Akun diverifikasi']);
        $this->assertDatabaseHas('activity_logs', ['title' => 'Tugas baru diajukan']);
        $this->assertDatabaseHas('activity_logs', ['title' => 'Tugas disetujui']);
        $this->assertDatabaseHas('activity_logs', ['title' => 'Lamaran tugas dikirim']);
        $this->assertDatabaseHas('activity_logs', ['title' => 'Status lamaran diperbarui']);
        $this->assertDatabaseHas('activity_logs', ['title' => 'Bukti transfer UMKM diunggah']);
        $this->assertDatabaseHas('activity_logs', ['title' => 'Sengketa baru diajukan']);

        $totalRecorded = ActivityLog::query()->count();
        $this->assertGreaterThanOrEqual(7, $totalRecorded);

        $this->actingAs($admin)
            ->get('/admin/logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/logs/index')
                ->where('stats.todayCount', $totalRecorded)
                ->has('logs', $totalRecorded)
            );
    }

    public function test_non_admin_cannot_access_activity_logs_page(): void
    {
        $worker = $this->makeUser('worker', 'worker-denied@example.test');
        $employer = $this->makeUser('employer', 'employer-denied@example.test');

        $this->actingAs($worker)
            ->get('/admin/logs')
            ->assertForbidden();

        $this->actingAs($employer)
            ->get('/admin/logs')
            ->assertForbidden();
    }
}
