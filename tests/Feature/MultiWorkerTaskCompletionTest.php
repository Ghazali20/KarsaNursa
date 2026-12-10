<?php

namespace Tests\Feature;

use App\Enums\TaskPaymentStatus;
use App\Models\Business;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Models\TaskPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MultiWorkerTaskCompletionTest extends TestCase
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
            'name' => ucfirst($role).' Multi',
            'email' => $email,
            'role' => $role,
            'phone' => '0816'.rand(10000000, 99999999),
            'verification_status' => 'approved',
            'password' => Hash::make('Password123!'),
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
            'verified_at' => now(),
        ])->save();

        return $user;
    }

    public function test_parent_task_stays_open_until_all_quota_workers_are_verified(): void
    {
        Storage::fake('public');

        $employer = $this->makeUser('employer', 'employer-multi@example.test');
        $worker1 = $this->makeUser('worker', 'worker1-multi@example.test');
        $worker2 = $this->makeUser('worker', 'worker2-multi@example.test');
        $worker3 = $this->makeUser('worker', 'worker3-multi@example.test');

        $business = Business::query()->create([
            'user_id' => $employer->id,
            'name' => 'UMKM Multi Kuota',
            'document_type' => 'nib',
            'category' => 'Logistik',
            'address' => 'Yogyakarta',
        ]);

        $task = Task::query()->create([
            'business_id' => $business->id,
            'title' => 'Packing 300 Paket Promo',
            'category' => 'Logistik',
            'status' => 'published',
            'description' => 'Membantu packing paket promo bersama tim.',
            'location_address' => 'Yogyakarta',
            'latitude' => -7.7956,
            'longitude' => 110.3695,
            'worker_quota' => 3,
            'wage_amount' => 100000,
            'application_deadline' => now()->addDays(2),
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHours(4),
            'published_at' => now(),
        ]);

        // 1. Pekerja 1 melamar, diterima, unggah bukti, dan diverifikasi UMKM
        $this->actingAs($worker1)
            ->post("/worker/tasks/{$task->id}/applications", [
                'applicant_note' => 'Siap membantu packing paket promo.',
                'schedule_confirmed' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $app1 = TaskApplication::query()
            ->where('task_id', $task->id)
            ->where('worker_id', $worker1->id)
            ->firstOrFail();

        $this->actingAs($employer)
            ->patch("/employer/tasks/{$task->id}/applications/{$app1->id}/decision", [
                'decision' => 'accepted',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $app1->update(['checked_in_at' => now()->subHour()]);

        $this->actingAs($worker1)
            ->post("/worker/applications/{$app1->id}/submit-proof", [
                'proof_photo' => UploadedFile::fake()->create('proof1.jpg', 100, 'image/jpeg'),
                'activity_notes' => 'Selesai 100 paket pertama.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($employer)
            ->post("/employer/tasks/{$task->id}/applications/{$app1->id}/approve-work", [
                'transfer_proof' => UploadedFile::fake()->create('tf1.pdf', 100, 'application/pdf'),
                'rating' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('published', $task->status);

        // Tugas masih tampil di marketplace Worker untuk sisa kuota (1/3 terisi)
        $this->actingAs($worker2)
            ->get('/worker/tasks')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tasks', 1)
                ->where('tasks.0.id', $task->id)
                ->where('tasks.0.acceptedCount', 1)
                ->where('tasks.0.remainingQuota', 2)
            );

        // 2. Pekerja 2 melamar, diterima, unggah bukti, dan diverifikasi UMKM
        $this->actingAs($worker2)
            ->post("/worker/tasks/{$task->id}/applications", [
                'applicant_note' => 'Saya juga siap membantu packing.',
                'schedule_confirmed' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $app2 = TaskApplication::query()
            ->where('task_id', $task->id)
            ->where('worker_id', $worker2->id)
            ->firstOrFail();

        $this->actingAs($employer)
            ->patch("/employer/tasks/{$task->id}/applications/{$app2->id}/decision", [
                'decision' => 'accepted',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $app2->update(['checked_in_at' => now()->subHour()]);

        $this->actingAs($worker2)
            ->post("/worker/applications/{$app2->id}/submit-proof", [
                'proof_photo' => UploadedFile::fake()->create('proof2.jpg', 100, 'image/jpeg'),
                'activity_notes' => 'Selesai 100 paket kedua.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($employer)
            ->post("/employer/tasks/{$task->id}/applications/{$app2->id}/approve-work", [
                'transfer_proof' => UploadedFile::fake()->create('tf2.pdf', 100, 'application/pdf'),
                'rating' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('published', $task->status);

        // Tugas masih tampil untuk pekerja ke-3 (2/3 terisi)
        $this->actingAs($worker3)
            ->get('/worker/tasks')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tasks', 1)
                ->where('tasks.0.remainingQuota', 1)
            );

        // 3. Pekerja 3 melamar & diterima -> kuota penuh (in_progress), belum completed
        $this->actingAs($worker3)
            ->post("/worker/tasks/{$task->id}/applications", [
                'applicant_note' => 'Siap mengisi slot terakhir.',
                'schedule_confirmed' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $app3 = TaskApplication::query()
            ->where('task_id', $task->id)
            ->where('worker_id', $worker3->id)
            ->firstOrFail();

        $this->actingAs($employer)
            ->patch("/employer/tasks/{$task->id}/applications/{$app3->id}/decision", [
                'decision' => 'accepted',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('in_progress', $task->status);

        $app3->update(['checked_in_at' => now()->subHour()]);

        // Pekerja 3 unggah bukti & diverifikasi UMKM -> baru tugas induk berubah menjadi completed
        $this->actingAs($worker3)
            ->post("/worker/applications/{$app3->id}/submit-proof", [
                'proof_photo' => UploadedFile::fake()->create('proof3.jpg', 100, 'image/jpeg'),
                'activity_notes' => 'Selesai 100 paket terakhir.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($employer)
            ->post("/employer/tasks/{$task->id}/applications/{$app3->id}/approve-work", [
                'transfer_proof' => UploadedFile::fake()->create('tf3.pdf', 100, 'application/pdf'),
                'rating' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('completed', $task->status);

        // Masing-masing pekerja memiliki baris TaskPayment independen dengan biaya admin 5%
        $this->assertSame(
            3,
            TaskPayment::query()
                ->whereIn('task_application_id', [$app1->id, $app2->id, $app3->id])
                ->where('status', TaskPaymentStatus::PendingAdminValidation->value)
                ->where('amount', 100000)
                ->where('admin_fee', 5000)
                ->where('total_paid_by_employer', 105000)
                ->count()
        );
    }
}
