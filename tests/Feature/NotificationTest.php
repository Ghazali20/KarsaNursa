<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function makeUser(string $role, string $email): User
    {
        $user = User::query()->create([
            'name' => ucfirst($role).' Notif',
            'email' => $email,
            'role' => $role,
            'phone' => '0814'.rand(10000000, 99999999),
            'verification_status' => 'approved',
            'password' => Hash::make('Password123!'),
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
            'verified_at' => now(),
        ])->save();

        return $user;
    }

    public function test_admin_and_employer_receive_notifications_and_can_mark_as_read(): void
    {
        Storage::fake('public');

        $admin = $this->makeUser('admin', 'admin-notif@example.test');
        $employer = $this->makeUser('employer', 'employer-notif@example.test');
        $worker = $this->makeUser('worker', 'worker-notif@example.test');

        $business = Business::query()->create([
            'user_id' => $employer->id,
            'name' => 'UMKM Notif Sejahtera',
            'document_type' => 'nib',
            'category' => 'Kuliner',
            'address' => 'Surabaya',
        ]);

        // 1. UMKM mengajukan tugas baru -> Admin menerima notifikasi
        $this->actingAs($employer)
            ->post('/employer/tasks', [
                'action' => 'submit',
                'title' => 'Pengemasan Snack Harian',
                'category' => 'Kuliner',
                'description' => 'Mengemas produk snack harian UMKM dengan rapi.',
                'location_address' => 'Surabaya',
                'latitude' => -7.2575,
                'longitude' => 112.7521,
                'attendance_radius_meters' => 100,
                'worker_quota' => 2,
                'wage_amount' => 120000,
                'application_deadline' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'starts_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'ends_at' => now()->addDays(3)->addHours(4)->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $admin->unreadNotifications()->count());

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.unreadNotificationsCount', 1)
                ->has('auth.notifications', 1)
                ->where('auth.notifications.0.href', '/admin/tasks')
            );

        $adminNotifId = (string) $admin->unreadNotifications()->firstOrFail()->getKey();

        // Admin menandai 1 notifikasi sebagai dibaca
        $this->actingAs($admin)
            ->post("/admin/notifications/{$adminNotifId}/read")
            ->assertRedirect();

        $this->assertSame(0, $admin->unreadNotifications()->count());

        $task = Task::query()->where('business_id', $business->id)->firstOrFail();

        // 2. Admin menyetujui tugas -> UMKM menerima notifikasi
        $this->actingAs($admin)
            ->patch("/admin/tasks/{$task->id}/approve")
            ->assertRedirect();

        $this->assertSame(1, $employer->unreadNotifications()->count());

        // 3. Worker melamar tugas -> UMKM menerima notifikasi pelamar baru
        $this->actingAs($worker)
            ->post("/worker/tasks/{$task->id}/applications", [
                'applicant_note' => 'Saya siap bekerja sesuai jadwal dan lokasi.',
                'schedule_confirmed' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $employer->unreadNotifications()->count());

        $application = TaskApplication::query()
            ->where('task_id', $task->id)
            ->where('worker_id', $worker->id)
            ->firstOrFail();

        // UMKM menerima lamaran, Worker mengirim bukti kerja -> UMKM menerima notif ke-3
        $this->actingAs($employer)
            ->patch("/employer/tasks/{$task->id}/applications/{$application->id}/decision", [
                'decision' => 'accepted',
            ])
            ->assertRedirect();

        $application->update(['checked_in_at' => now()->subHour()]);

        $proofFile = UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg');
        $this->actingAs($worker)
            ->post("/worker/applications/{$application->id}/submit-proof", [
                'proof_photo' => $proofFile,
                'activity_notes' => 'Pekerjaan selesai dengan baik.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(3, $employer->unreadNotifications()->count());

        $this->actingAs($employer)
            ->get('/employer/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.unreadNotificationsCount', 3)
                ->has('auth.notifications', 3)
            );

        // UMKM menandai semua notifikasi sebagai dibaca
        $this->actingAs($employer)
            ->post('/employer/notifications/read-all')
            ->assertRedirect();

        $this->assertSame(0, $employer->unreadNotifications()->count());
    }

    public function test_worker_cannot_access_admin_or_employer_notification_endpoints(): void
    {
        $worker = $this->makeUser('worker', 'worker-blocked@example.test');

        $this->actingAs($worker)
            ->post('/admin/notifications/read-all')
            ->assertForbidden();

        $this->actingAs($worker)
            ->post('/employer/notifications/read-all')
            ->assertForbidden();
    }
}
