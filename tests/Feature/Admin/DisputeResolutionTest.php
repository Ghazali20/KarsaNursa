<?php

namespace Tests\Feature\Admin;

use App\Models\Business;
use App\Models\Report;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Models\TaskDispute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DisputeResolutionTest extends TestCase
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
            'name' => ucfirst($role).' Test',
            'email' => $email,
            'role' => $role,
            'phone' => '0812'.rand(10000000, 99999999),
            'verification_status' => 'approved',
            'password' => Hash::make('Password123!'),
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
            'verified_at' => now(),
        ])->save();

        return $user;
    }

    /**
     * @return array{admin: User, employer: User, worker: User, application: TaskApplication}
     */
    private function seedScenario(): array
    {
        $admin = $this->makeUser('admin', 'admin-dispute@example.test');
        $employer = $this->makeUser('employer', 'employer-dispute@example.test');
        $worker = $this->makeUser('worker', 'worker-dispute@example.test');

        $business = Business::query()->create([
            'user_id' => $employer->id,
            'name' => 'UMKM Nusantara',
            'document_type' => 'nib',
            'category' => 'Logistik',
            'address' => 'Jakarta',
        ]);

        $task = Task::query()->create([
            'business_id' => $business->id,
            'title' => 'Pengemasan Paket Harian',
            'category' => 'Logistik',
            'status' => 'published',
            'description' => 'Mengemas paket harian UMKM.',
            'location_address' => 'Jakarta',
            'latitude' => -6.2088,
            'longitude' => 106.8456,
            'worker_quota' => 2,
            'wage_amount' => 150000,
            'application_deadline' => now()->addDays(2),
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHours(4),
        ]);

        $application = TaskApplication::query()->create([
            'task_id' => $task->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'schedule_confirmed' => true,
        ]);

        return [
            'admin' => $admin,
            'employer' => $employer,
            'worker' => $worker,
            'application' => $application,
        ];
    }

    public function test_worker_can_submit_dispute_with_evidence(): void
    {
        Storage::fake('public');
        $data = $this->seedScenario();

        $file = UploadedFile::fake()->create('bukti-sengketa.pdf', 120, 'application/pdf');

        $response = $this->actingAs($data['worker'])->post(
            "/worker/applications/{$data['application']->id}/disputes",
            [
                'title' => 'Ketidaksesuaian durasi kerja',
                'priority' => 'high',
                'description' => 'Durasi kerja aktual melebihi jadwal yang disepakati di sistem.',
                'evidence' => $file,
            ]
        );

        $response->assertRedirect();

        $dispute = TaskDispute::query()->first();
        $this->assertNotNull($dispute);
        $this->assertSame($data['worker']->id, $dispute->reporter_id);
        $this->assertSame($data['employer']->id, $dispute->reported_user_id);
        $this->assertSame('waiting_employer', $dispute->status);
        $this->assertSame('high', $dispute->priority);
        $this->assertNotNull($dispute->evidence_path);
        $this->assertStringStartsWith('#KN-D', (string) $dispute->dispute_code);
        Storage::disk('public')->assertExists((string) $dispute->evidence_path);
    }

    public function test_employer_can_submit_dispute_for_accepted_application(): void
    {
        $data = $this->seedScenario();

        $response = $this->actingAs($data['employer'])->post(
            "/employer/applications/{$data['application']->id}/disputes",
            [
                'title' => 'Bukti kerja ditolak',
                'priority' => 'medium',
                'description' => 'Foto hasil pekerjaan yang diunggah tidak sesuai dengan hasil di lokasi.',
            ]
        );

        $response->assertRedirect();

        $dispute = TaskDispute::query()->first();
        $this->assertNotNull($dispute);
        $this->assertSame($data['employer']->id, $dispute->reporter_id);
        $this->assertSame($data['worker']->id, $dispute->reported_user_id);
        $this->assertSame('waiting_worker', $dispute->status);
    }

    public function test_non_admin_cannot_access_admin_reports_or_moderation_endpoints(): void
    {
        $data = $this->seedScenario();

        $report = Report::query()->create([
            'type' => 'dispute',
            'reporter_id' => $data['worker']->id,
            'reporter_name_snapshot' => $data['worker']->name,
            'reporter_role_snapshot' => 'worker',
            'reported_user_id' => $data['employer']->id,
            'reported_user_name_snapshot' => $data['employer']->name,
            'task_application_id' => $data['application']->id,
            'task_title_snapshot' => 'Tugas Harian',
            'category' => 'payment',
            'subject' => 'Nominal upah',
            'description' => 'Nominal upah yang dibayarkan tidak sesuai dengan deskripsi tugas.',
            'status' => 'pending',
        ]);

        $this->actingAs($data['worker'])
            ->get('/admin/reports')
            ->assertForbidden();

        $this->actingAs($data['employer'])
            ->get('/admin/reports')
            ->assertForbidden();

        $this->actingAs($data['worker'])
            ->patch("/admin/reports/{$report->id}/status", [
                'status' => 'in_progress',
                'admin_resolution_note' => 'Sedang ditinjau oleh pekerja.',
            ])
            ->assertForbidden();

        $this->actingAs($data['employer'])
            ->patch("/admin/reports/{$report->id}/status", [
                'status' => 'resolved',
                'admin_resolution_note' => 'Diselesaikan sepihak.',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_view_mediate_and_resolve_dispute(): void
    {
        $data = $this->seedScenario();

        $report = Report::query()->create([
            'type' => 'dispute',
            'reporter_id' => $data['worker']->id,
            'reporter_name_snapshot' => $data['worker']->name,
            'reporter_role_snapshot' => 'worker',
            'reported_user_id' => $data['employer']->id,
            'reported_user_name_snapshot' => $data['employer']->name,
            'task_application_id' => $data['application']->id,
            'task_title_snapshot' => 'Tugas Harian',
            'category' => 'payment',
            'subject' => 'Ketidaksesuaian durasi kerja',
            'description' => 'Tambahan waktu lembur belum tercatat di pembayaran.',
            'status' => 'pending',
        ]);

        $this->actingAs($data['admin'])
            ->get('/admin/reports')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/reports/index')
                ->where('stats.total', 1)
                ->where('stats.pending', 1)
                ->has('reports.data', 1)
            );

        $this->actingAs($data['admin'])
            ->patch("/admin/reports/{$report->id}/status", [
                'status' => 'in_progress',
                'admin_resolution_note' => 'Laporan sedang ditinjau oleh tim mediasi admin.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'in_progress',
        ]);

        $this->actingAs($data['admin'])
            ->patch("/admin/reports/{$report->id}/status", [
                'status' => 'resolved',
                'admin_resolution_note' => 'Kedua belah pihak sepakat menambahkan kompensasi sesuai log presensi.',
            ])
            ->assertRedirect();

        $report->refresh();
        $this->assertSame('resolved', $report->status);
        $this->assertSame($data['admin']->id, $report->assigned_admin_id);
        $this->assertNotNull($report->resolved_at);
    }
}
