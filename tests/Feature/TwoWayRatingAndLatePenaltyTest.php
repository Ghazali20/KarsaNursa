<?php

namespace Tests\Feature;

use App\Enums\TaskPaymentStatus;
use App\Models\Business;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Models\TaskPayment;
use App\Models\TaskReview;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Services\LatePenaltyCalculator;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TwoWayRatingAndLatePenaltyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    public function test_progressive_late_penalty_calculator_rules(): void
    {
        $endsAt = Carbon::parse('2026-12-10 17:00:00');

        // 1. Tepat waktu -> 0%
        $onTime = LatePenaltyCalculator::calculate(100_000, $endsAt, Carbon::parse('2026-12-10 17:00:00'));
        $this->assertSame(0, $onTime['late_minutes']);
        $this->assertSame(0, $onTime['late_penalty_percent']);
        $this->assertSame(0, $onTime['late_penalty_amount']);
        $this->assertSame(100_000, $onTime['net_wage']);
        $this->assertSame(5_000, $onTime['admin_fee']);
        $this->assertSame(105_000, $onTime['total_paid_by_employer']);

        // 2. Terlambat 30 menit (jam ke-1) -> 5%
        $late30 = LatePenaltyCalculator::calculate(100_000, $endsAt, Carbon::parse('2026-12-10 17:30:00'));
        $this->assertSame(30, $late30['late_minutes']);
        $this->assertSame(5, $late30['late_penalty_percent']);
        $this->assertSame(5_000, $late30['late_penalty_amount']);
        $this->assertSame(95_000, $late30['net_wage']);
        $this->assertSame(4_750, $late30['admin_fee']);
        $this->assertSame(99_750, $late30['total_paid_by_employer']);

        // 3. Terlambat 75 menit (jam ke-2) -> 7%
        $late75 = LatePenaltyCalculator::calculate(100_000, $endsAt, Carbon::parse('2026-12-10 18:15:00'));
        $this->assertSame(75, $late75['late_minutes']);
        $this->assertSame(7, $late75['late_penalty_percent']);
        $this->assertSame(7_000, $late75['late_penalty_amount']);
        $this->assertSame(93_000, $late75['net_wage']);
        $this->assertSame(4_650, $late75['admin_fee']);
        $this->assertSame(97_650, $late75['total_paid_by_employer']);

        // 4. Terlambat 130 menit (jam ke-3) -> 9%
        $late130 = LatePenaltyCalculator::calculate(100_000, $endsAt, Carbon::parse('2026-12-10 19:10:00'));
        $this->assertSame(130, $late130['late_minutes']);
        $this->assertSame(9, $late130['late_penalty_percent']);
        $this->assertSame(9_000, $late130['late_penalty_amount']);
        $this->assertSame(91_000, $late130['net_wage']);
        $this->assertSame(4_550, $late130['admin_fee']);
        $this->assertSame(95_550, $late130['total_paid_by_employer']);

        // 5. Terlambat ekstrem (40 jam) -> cap 50%
        $lateMax = LatePenaltyCalculator::calculate(100_000, $endsAt, Carbon::parse('2026-12-12 09:00:00'));
        $this->assertSame(50, $lateMax['late_penalty_percent']);
        $this->assertSame(50_000, $lateMax['late_penalty_amount']);
        $this->assertSame(50_000, $lateMax['net_wage']);
        $this->assertSame(2_500, $lateMax['admin_fee']);
        $this->assertSame(52_500, $lateMax['total_paid_by_employer']);
    }

    public function test_late_proof_submission_applies_progressive_deduction_and_escrow_fee(): void
    {
        [$employer, $business, $worker] = $this->seedUsers();

        $endsAt = now()->subMinutes(75);
        $task = $this->createPublishedTask($business, 100_000, $endsAt);

        $application = TaskApplication::query()->create([
            'task_id' => $task->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'schedule_confirmed' => true,
            'checked_in_at' => now()->subHours(2),
        ]);

        TaskPayment::query()->create([
            'task_application_id' => $application->id,
            'base_wage' => 100_000,
            'amount' => 100_000,
            'admin_fee' => 5_000,
            'total_paid_by_employer' => 105_000,
            'status' => TaskPaymentStatus::PendingEmployerTransfer->value,
        ]);

        $this->actingAs($worker)
            ->post("/worker/applications/{$application->id}/submit-proof", [
                'proof_photo' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
                'activity_notes' => 'Selesai terlambat karena kendala di lokasi.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $payment = TaskPayment::query()->where('task_application_id', $application->id)->firstOrFail();
        $this->assertSame(100_000, $payment->base_wage);
        $this->assertGreaterThanOrEqual(75, $payment->late_minutes);
        $this->assertSame(7, $payment->late_penalty_percent);
        $this->assertSame(7_000, $payment->late_penalty_amount);
        $this->assertSame(93_000, $payment->amount);
        $this->assertSame(4_650, $payment->admin_fee);
        $this->assertSame(97_650, $payment->total_paid_by_employer);

        $this->actingAs($employer)
            ->post("/employer/tasks/{$task->id}/applications/{$application->id}/approve-work", [
                'transfer_proof' => UploadedFile::fake()->create('tf.pdf', 100, 'application/pdf'),
                'rating' => 4,
                'review_comment' => 'Hasil baik meski sedikit terlambat.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $payment->refresh();
        $this->assertSame(93_000, $payment->amount);
        $this->assertSame(4_650, $payment->admin_fee);
        $this->assertSame(97_650, $payment->total_paid_by_employer);
        $this->assertSame(TaskPaymentStatus::PendingAdminValidation->value, $payment->status);
    }

    public function test_two_way_rating_updates_averages_and_prevents_duplicate_reviews(): void
    {
        [$employer, $business, $worker] = $this->seedUsers();

        $task1 = $this->createPublishedTask($business, 150_000, now()->addHours(4));
        $task2 = $this->createPublishedTask($business, 150_000, now()->addHours(6));

        $app1 = TaskApplication::query()->create([
            'task_id' => $task1->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'schedule_confirmed' => true,
            'proof_submitted_at' => now(),
        ]);

        $app2 = TaskApplication::query()->create([
            'task_id' => $task2->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'schedule_confirmed' => true,
            'proof_submitted_at' => now(),
        ]);

        // UMKM menyetujui dan memberi rating 5 pada app1, rating 3 pada app2 -> rata-rata 4.00
        $this->actingAs($employer)
            ->post("/employer/tasks/{$task1->id}/applications/{$app1->id}/approve-work", [
                'transfer_proof' => UploadedFile::fake()->create('tf1.pdf', 100, 'application/pdf'),
                'rating' => 5,
                'review_comment' => 'Sangat cekatan!',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($employer)
            ->post("/employer/tasks/{$task2->id}/applications/{$app2->id}/approve-work", [
                'transfer_proof' => UploadedFile::fake()->create('tf2.pdf', 100, 'application/pdf'),
                'rating' => 3,
                'review_comment' => 'Cukup baik.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $workerProfile = $worker->workerProfile()->firstOrFail();
        $this->assertSame(4.0, (float) $workerProfile->rating_avg);
        $this->assertSame(2, $workerProfile->rating_count);

        // Dashboard Worker menampilkan rata-rata rating nyata
        $this->actingAs($worker)
            ->get('/worker/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ratingScore', 4)
                ->where('ratingCount', 2)
            );

        // Worker memberi rating 5 ke UMKM pada app1 & 4 pada app2 -> rata-rata 4.50
        $this->actingAs($worker)
            ->post("/worker/applications/{$app1->id}/review", [
                'rating' => 5,
                'comment' => 'UMKM sangat ramah dan jelas arahannya.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($worker)
            ->post("/worker/applications/{$app2->id}/review", [
                'rating' => 4,
                'comment' => 'Pembayaran lancar.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Worker tidak bisa memberi ulasan ganda untuk app1
        $this->actingAs($worker)
            ->post("/worker/applications/{$app1->id}/review", [
                'rating' => 1,
                'comment' => 'Duplikat.',
            ])
            ->assertSessionHasErrors('review');

        $business->refresh();
        $this->assertSame(4.5, (float) $business->rating_avg);
        $this->assertSame(2, $business->rating_count);
        $this->assertSame(4, TaskReview::query()->count());

        // Halaman detail tugas menampilkan badge rating UMKM
        $this->actingAs($worker)
            ->get("/worker/tasks/{$task1->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('task.businessRatingAvg', 4.5)
                ->where('task.businessRatingCount', 2)
            );

        // Halaman riwayat kerja Worker menampilkan status sudah diulas dan canReview = false
        $this->actingAs($worker)
            ->get('/worker/history')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.rating', '4,0')
                ->where('profile.reviewCount', 2)
                ->where('histories.0.canReview', false)
            );

        // Simulasikan pencairan dana app1 agar completedTasks terhitung real-time di Kelola Pelamar UMKM
        TaskPayment::query()
            ->where('task_application_id', $app1->id)
            ->update(['status' => TaskPaymentStatus::Disbursed->value, 'disbursed_at' => now()]);

        $this->actingAs($employer)
            ->get('/employer/applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('applications.0.rating', '4.0')
                ->where('applications.0.ratingCount', 2)
                ->where('applications.0.completedTasks', 1)
            );

        // Halaman Tugas Aktif Worker menerima koordinat tugas untuk pelacakan GPS Haversine
        $this->actingAs($worker)
            ->get('/worker/applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('applications.0.taskLatitude', -7.7956)
                ->where('applications.0.taskLongitude', 110.3695)
            );
    }

    /**
     * @return array{User, Business, User}
     */
    private function seedUsers(): array
    {
        $employer = User::query()->create([
            'name' => 'Pemilik UMKM Rating',
            'email' => 'employer-rating@example.com',
            'phone' => '081200011122',
            'role' => 'employer',
            'verification_status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $business = Business::query()->create([
            'user_id' => $employer->id,
            'name' => 'UMKM Berkah Nusantara',
            'document_type' => 'nib',
            'category' => 'Kuliner',
            'address' => 'Yogyakarta',
        ]);

        $worker = User::query()->create([
            'name' => 'Pekerja Rating',
            'email' => 'worker-rating@example.com',
            'phone' => '081300011122',
            'role' => 'worker',
            'verification_status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        WorkerProfile::query()->create([
            'user_id' => $worker->id,
            'identity_type' => 'ktp',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => 'Pekerja Rating',
        ]);

        return [$employer, $business, $worker];
    }

    private function createPublishedTask(Business $business, int $wageAmount, CarbonInterface $endsAt): Task
    {
        return Task::query()->create([
            'business_id' => $business->id,
            'title' => 'Tugas Evaluasi '.$endsAt->format('His'),
            'category' => 'Operasional',
            'description' => 'Deskripsi tugas uji.',
            'location_address' => 'Yogyakarta',
            'latitude' => -7.7956,
            'longitude' => 110.3695,
            'worker_quota' => 1,
            'wage_amount' => $wageAmount,
            'application_deadline' => now()->addDay(),
            'starts_at' => now()->subHours(4),
            'ends_at' => $endsAt,
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
    }
}
