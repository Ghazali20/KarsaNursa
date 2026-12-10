<?php

namespace Tests\Feature;

use App\Enums\TaskPaymentStatus;
use App\Models\Business;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Models\TaskPayment;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SystemEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_worker_registration_rejects_non_bca_and_accepts_bca(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Pekerja Non BCA',
            'email' => 'nonbca@example.com',
            'role' => 'worker',
            'phone' => '081234000111',
            'bank_name' => 'Mandiri',
            'account_number' => '1234567890',
            'account_holder_name' => 'Pekerja Non BCA',
            'identity_type' => 'ktp',
            'verification_document' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('bank_name');

        $this->post(route('register.store'), [
            'name' => 'Pekerja BCA',
            'email' => 'bca@example.com',
            'role' => 'worker',
            'phone' => '081234000222',
            'bank_name' => 'BCA',
            'account_number' => '5220304411',
            'account_holder_name' => 'Pekerja BCA',
            'identity_type' => 'ktp',
            'verification_document' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('worker_profiles', [
            'bank_name' => 'BCA',
            'account_number' => '5220304411',
        ]);
    }

    public function test_checkin_is_locked_before_schedule_and_allowed_within_thirty_minutes(): void
    {
        [$employer, $business, $worker] = $this->seedUsers();

        // 1. Jadwal masih besok -> Check-in wajib ditolak
        $futureTask = Task::query()->create([
            'business_id' => $business->id,
            'title' => 'Tugas Besok',
            'category' => 'Operasional',
            'description' => 'Deskripsi tugas besok.',
            'location_address' => 'Yogyakarta',
            'latitude' => -7.7956,
            'longitude' => 110.3695,
            'worker_quota' => 1,
            'wage_amount' => 100_000,
            'application_deadline' => now()->addDays(2),
            'starts_at' => now()->addDay()->setTime(9, 0),
            'ends_at' => now()->addDay()->setTime(15, 0),
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $futureApp = TaskApplication::query()->create([
            'task_id' => $futureTask->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'schedule_confirmed' => true,
        ]);

        $this->actingAs($worker)
            ->post("/worker/applications/{$futureApp->id}/check-in")
            ->assertSessionHasErrors('attendance');

        $this->assertNull($futureApp->fresh()->checked_in_at);

        // 2. Jadwal hari ini dalam toleransi 20 menit sebelum starts_at -> Check-in berhasil
        $todayTask = Task::query()->create([
            'business_id' => $business->id,
            'title' => 'Tugas Hari Ini',
            'category' => 'Operasional',
            'description' => 'Deskripsi tugas hari ini.',
            'location_address' => 'Yogyakarta',
            'latitude' => -7.7956,
            'longitude' => 110.3695,
            'worker_quota' => 1,
            'wage_amount' => 100_000,
            'application_deadline' => now()->addDay(),
            'starts_at' => now()->addMinutes(20),
            'ends_at' => now()->addHours(4),
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $todayApp = TaskApplication::query()->create([
            'task_id' => $todayTask->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'schedule_confirmed' => true,
        ]);

        $this->actingAs($worker)
            ->post("/worker/applications/{$todayApp->id}/check-in")
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertNotNull($todayApp->fresh()->checked_in_at);
    }

    public function test_worker_cannot_submit_proof_before_checkin_and_succeeds_after_checkin(): void
    {
        [, $business, $worker] = $this->seedUsers();

        $task = Task::query()->create([
            'business_id' => $business->id,
            'title' => 'Tugas Wajib Check-in',
            'category' => 'Operasional',
            'description' => 'Deskripsi tugas.',
            'location_address' => 'Yogyakarta',
            'latitude' => -7.7956,
            'longitude' => 110.3695,
            'worker_quota' => 1,
            'wage_amount' => 100_000,
            'application_deadline' => now()->addDay(),
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addHours(4),
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $application = TaskApplication::query()->create([
            'task_id' => $task->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'schedule_confirmed' => true,
        ]);

        // Belum Check-in -> kirim bukti kerja wajib ditolak
        $this->actingAs($worker)
            ->post("/worker/applications/{$application->id}/submit-proof", [
                'proof_photo' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
                'activity_notes' => 'Mencoba kirim bukti sebelum check-in.',
            ])
            ->assertSessionHasErrors('proof_photo');

        $this->assertNull($application->fresh()->proof_submitted_at);

        // Check-in terlebih dahulu -> kirim bukti kerja berhasil
        $this->actingAs($worker)
            ->post("/worker/applications/{$application->id}/check-in")
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($worker)
            ->post("/worker/applications/{$application->id}/submit-proof", [
                'proof_photo' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
                'activity_notes' => 'Selesai setelah check-in.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertNotNull($application->fresh()->proof_submitted_at);
    }

    public function test_day_h_reminder_notification_is_triggered_without_duplication(): void
    {
        Mail::fake();

        [, $business, $worker] = $this->seedUsers();

        $todayTask = Task::query()->create([
            'business_id' => $business->id,
            'title' => 'Tugas Hari H Reminder',
            'category' => 'Operasional',
            'description' => 'Deskripsi.',
            'location_address' => 'Yogyakarta',
            'latitude' => -7.7956,
            'longitude' => 110.3695,
            'worker_quota' => 1,
            'wage_amount' => 100_000,
            'application_deadline' => now()->addDay(),
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(5),
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $app = TaskApplication::query()->create([
            'task_id' => $todayTask->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'schedule_confirmed' => true,
        ]);

        // Kunjungan pertama -> mengirim 1 notifikasi hari-H (database + mail) dan mengisi start_reminder_sent_at
        $this->actingAs($worker)->get('/worker/applications')->assertOk();
        // Kunjungan kedua & command terjadwal -> tidak menduplikasi notifikasi
        $this->actingAs($worker)->get('/worker/applications')->assertOk();
        $this->artisan('tasks:send-start-reminders')->assertSuccessful();

        $this->assertNotNull($app->fresh()->start_reminder_sent_at);

        $reminders = $worker->notifications()
            ->get()
            ->filter(fn ($n): bool => data_get($n->data, 'type') === 'task_reminder');

        $this->assertCount(1, $reminders);
    }

    public function test_employer_task_creation_persists_map_coordinates(): void
    {
        [$employer, $business] = $this->seedUsers();

        $this->actingAs($employer)
            ->post('/employer/tasks', [
                'title' => 'Tugas Peta Lokasi',
                'category' => 'Operasional',
                'description' => 'Tugas dengan pin peta otomatis.',
                'location_address' => 'Jl. Malioboro No. 1, Yogyakarta',
                'latitude' => '-7.792600',
                'longitude' => '110.365800',
                'worker_quota' => 2,
                'wage_amount' => 90_000,
                'application_deadline' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'starts_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'ends_at' => now()->addDays(3)->addHours(4)->format('Y-m-d H:i:s'),
                'action' => 'submit',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'business_id' => $business->id,
            'title' => 'Tugas Peta Lokasi',
            'latitude' => -7.7926,
            'longitude' => 110.3658,
        ]);
    }

    public function test_employer_can_edit_and_resubmit_rejected_task_to_pending_review(): void
    {
        [$employer, $business, , $admin] = $this->seedUsers();

        $rejectedTask = Task::query()->create([
            'business_id' => $business->id,
            'title' => 'Tugas Ditolak Awal',
            'category' => 'Retail',
            'description' => 'Deskripsi awal tugas yang ditolak.',
            'location_address' => 'Yogyakarta',
            'latitude' => -7.7956,
            'longitude' => 110.3695,
            'worker_quota' => 1,
            'wage_amount' => 80_000,
            'application_deadline' => now()->addDays(2),
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHours(4),
            'status' => 'rejected',
            'admin_note' => 'Deskripsi kurang jelas.',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now()->subHour(),
        ]);

        // Mengakses /employer/tasks/{id}/edit diarahkan ke /employer/tasks?edit={id}
        $this->actingAs($employer)
            ->get("/employer/tasks/{$rejectedTask->id}/edit")
            ->assertRedirect(route('employer.tasks.index', ['edit' => $rejectedTask->id]));

        // Simpan & Ajukan Ulang ke Admin
        $this->actingAs($employer)
            ->patch("/employer/tasks/{$rejectedTask->id}", [
                'title' => 'Tugas Direvisi Lengkap',
                'category' => 'Retail',
                'description' => 'Deskripsi lengkap tugas yang sudah direvisi sesuai catatan admin.',
                'requirements' => 'Teliti dan tepat waktu',
                'instructions' => 'Datang 15 menit lebih awal.',
                'location_address' => 'Jl. Kaliurang Km 5, Yogyakarta',
                'latitude' => '-7.765000',
                'longitude' => '110.378000',
                'attendance_radius_meters' => 150,
                'application_deadline' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'starts_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'ends_at' => now()->addDays(3)->addHours(5)->format('Y-m-d H:i:s'),
                'worker_quota' => 2,
                'wage_amount' => 95_000,
                'action' => 'submit',
            ])
            ->assertRedirect(route('employer.tasks.index'))
            ->assertSessionHasNoErrors();

        $rejectedTask->refresh();
        $this->assertSame('pending_review', $rejectedTask->status);
        $this->assertSame('Tugas Direvisi Lengkap', $rejectedTask->title);
        $this->assertNull($rejectedTask->admin_note);
        $this->assertNotNull($rejectedTask->submitted_at);
        $this->assertGreaterThan(0, $admin->notifications()->count());
    }

    public function test_disbursed_payment_completes_application_moves_to_history_and_shows_proof_in_earnings(): void
    {
        [$employer, $business, $worker, $admin] = $this->seedUsers();

        $task = Task::query()->create([
            'business_id' => $business->id,
            'title' => 'Tugas Disbursed',
            'category' => 'Operasional',
            'description' => 'Deskripsi.',
            'location_address' => 'Yogyakarta',
            'latitude' => -7.7956,
            'longitude' => 110.3695,
            'worker_quota' => 1,
            'wage_amount' => 120_000,
            'application_deadline' => now()->addDay(),
            'starts_at' => now()->subHours(3),
            'ends_at' => now()->addHours(2),
            'status' => 'in_progress',
            'published_at' => now()->subDay(),
        ]);

        $application = TaskApplication::query()->create([
            'task_id' => $task->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'schedule_confirmed' => true,
            'proof_submitted_at' => now(),
        ]);

        $payment = TaskPayment::query()->create([
            'task_application_id' => $application->id,
            'base_wage' => 120_000,
            'amount' => 120_000,
            'admin_fee' => 6_000,
            'total_paid_by_employer' => 126_000,
            'status' => TaskPaymentStatus::ValidatedByAdmin->value,
        ]);

        $this->actingAs($admin)
            ->post("/admin/payments/{$payment->id}/disburse", [
                'disbursement_proof' => UploadedFile::fake()->create('disburse.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $application->refresh();
        $payment->refresh();

        $this->assertSame('completed', $application->status);
        $this->assertSame(TaskPaymentStatus::Disbursed->value, $payment->status);
        $this->assertNotNull($payment->admin_disbursement_proof_path);

        // Masih tercatat di riwayat pengajuan lamaran (/worker/applications) dengan status completed & paymentStatus disbursed
        $this->actingAs($worker)
            ->get('/worker/applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('applications.0.status', 'completed')
                ->where('applications.0.paymentStatus', 'disbursed')
                ->where('applications.0.taskLatitude', -7.7956)
                ->where('applications.0.taskLongitude', 110.3695)
            );

        // Muncul di Riwayat Kerja Worker (/worker/history)
        $this->actingAs($worker)
            ->get('/worker/history')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('histories', 1)
                ->where('histories.0.statusKey', 'approved')
            );

        // Bukti transfer pencairan Admin tersedia di /worker/earnings beserta detail rekening BCA
        $this->actingAs($worker)
            ->get('/worker/earnings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('items', 1)
                ->where('items.0.adminDisbursementProofUrl', Storage::url((string) $payment->admin_disbursement_proof_path))
                ->where('items.0.bankName', 'BCA')
                ->where('items.0.accountNumber', '5220304411')
                ->where('items.0.accountHolderName', 'Pekerja Uji')
            );

        // Real-time completedTasks di Kelola Pelamar UMKM
        $this->actingAs($employer)
            ->get('/employer/applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('applications.0.completedTasks', 1)
                ->where('applications.0.rating', '0.0')
                ->where('applications.0.ratingCount', 0)
            );
    }

    /**
     * @return array{User, Business, User, User}
     */
    private function seedUsers(): array
    {
        $employer = User::query()->create([
            'name' => 'Pemilik UMKM Uji',
            'email' => 'employer-enh@example.com',
            'phone' => '081200099911',
            'role' => 'employer',
            'verification_status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $business = Business::query()->create([
            'user_id' => $employer->id,
            'name' => 'UMKM Uji Lokasi',
            'document_type' => 'nib',
            'category' => 'Kuliner',
            'address' => 'Yogyakarta',
        ]);

        $worker = User::query()->create([
            'name' => 'Pekerja Uji',
            'email' => 'worker-enh@example.com',
            'phone' => '081300099911',
            'role' => 'worker',
            'verification_status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        WorkerProfile::query()->create([
            'user_id' => $worker->id,
            'identity_type' => 'ktp',
            'bank_name' => 'BCA',
            'account_number' => '5220304411',
            'account_holder_name' => 'Pekerja Uji',
        ]);

        $admin = User::query()->create([
            'name' => 'Admin Uji',
            'email' => 'admin-enh@example.com',
            'phone' => '081400099911',
            'role' => 'admin',
            'verification_status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        return [$employer, $business, $worker, $admin];
    }
}
