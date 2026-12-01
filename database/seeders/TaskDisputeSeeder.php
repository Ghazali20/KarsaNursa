<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Models\TaskDispute;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskDisputeSeeder extends Seeder
{
    public function run(): void
    {
        if (TaskDispute::query()->exists()) {
            return;
        }

        $admin = User::query()->where('role', 'admin')->first();
        $employer = User::query()->where('role', 'employer')->first();
        $worker = User::query()->where('role', 'worker')->first();

        if (! $employer || ! $worker) {
            return;
        }

        $business = Business::query()->where('user_id', $employer->id)->first();
        if (! $business) {
            return;
        }

        $task1 = Task::query()->firstOrCreate(
            [
                'business_id' => $business->id,
                'title' => 'Pengemasan Paket Hampers Lebaran',
            ],
            [
                'category' => 'Logistik',
                'status' => 'published',
                'description' => 'Membantu pengemasan dan pelabelan hampers UMKM.',
                'location_address' => 'Jakarta Selatan',
                'latitude' => -6.2088,
                'longitude' => 106.8456,
                'worker_quota' => 3,
                'wage_amount' => 150000,
                'application_deadline' => now()->subDays(4),
                'starts_at' => now()->subDays(3),
                'ends_at' => now()->subDays(3)->addHours(4),
                'published_at' => now()->subDays(5),
            ]
        );

        $task2 = Task::query()->firstOrCreate(
            [
                'business_id' => $business->id,
                'title' => 'Input Data Stok Gudang Harian',
            ],
            [
                'category' => 'Administrasi',
                'status' => 'published',
                'description' => 'Rekap data keluar masuk barang gudang.',
                'location_address' => 'Jakarta Selatan',
                'latitude' => -6.2088,
                'longitude' => 106.8456,
                'worker_quota' => 2,
                'wage_amount' => 120000,
                'application_deadline' => now()->subDays(3),
                'starts_at' => now()->subDays(2),
                'ends_at' => now()->subDays(2)->addHours(3),
                'published_at' => now()->subDays(4),
            ]
        );

        $app1 = TaskApplication::query()->firstOrCreate(
            [
                'task_id' => $task1->id,
                'worker_id' => $worker->id,
            ],
            [
                'status' => 'accepted',
                'applicant_note' => 'Saya berpengalaman di bagian pengemasan dan siap hadir tepat waktu.',
                'schedule_confirmed' => true,
                'checked_in_at' => now()->subDays(3),
                'checked_out_at' => now()->subDays(3)->addHours(5),
                'proof_submitted_at' => now()->subDays(3)->addHours(5),
            ]
        );

        $app2 = TaskApplication::query()->firstOrCreate(
            [
                'task_id' => $task2->id,
                'worker_id' => $worker->id,
            ],
            [
                'status' => 'accepted',
                'applicant_note' => 'Terbiasa menggunakan spreadsheet untuk pencatatan stok.',
                'schedule_confirmed' => true,
                'checked_in_at' => now()->subDays(2),
                'checked_out_at' => now()->subDays(2)->addHours(3),
                'proof_submitted_at' => now()->subDays(2)->addHours(3),
            ]
        );

        TaskDispute::query()->create([
            'dispute_code' => '#KN-D0001',
            'task_id' => $task1->id,
            'task_application_id' => $app1->id,
            'reporter_id' => $worker->id,
            'reported_user_id' => $employer->id,
            'title' => 'Ketidaksesuaian durasi kerja',
            'description' => 'Pekerjaan berlangsung 5 jam karena tambahan 40 paket mendadak, namun catatan di tugas hanya terhitung 4 jam sesuai jadwal awal.',
            'priority' => 'high',
            'status' => 'waiting_employer',
            'created_at' => now()->subHours(10),
            'updated_at' => now()->subHours(10),
        ]);

        TaskDispute::query()->create([
            'dispute_code' => '#KN-D0002',
            'task_id' => $task2->id,
            'task_application_id' => $app2->id,
            'reporter_id' => $employer->id,
            'reported_user_id' => $worker->id,
            'title' => 'Bukti kerja ditolak',
            'description' => 'Foto hasil rekap stok yang diunggah kurang jelas pada bagian total akhir sehingga perlu konfirmasi ulang sebelum pencairan upah.',
            'priority' => 'medium',
            'status' => 'mediation',
            'created_at' => now()->subDays(1),
            'updated_at' => now()->subHours(6),
        ]);

        TaskDispute::query()->create([
            'dispute_code' => '#KN-D0003',
            'task_id' => $task1->id,
            'task_application_id' => $app1->id,
            'reporter_id' => $worker->id,
            'reported_user_id' => $employer->id,
            'title' => 'Nominal upah lembur',
            'description' => 'Selisih perhitungan upah tambahan untuk shift sore sudah didiskusikan bersama admin.',
            'priority' => 'low',
            'status' => 'resolved',
            'resolution_note' => 'Kedua belah pihak sepakat menambahkan kompensasi lembur Rp 25.000 berdasarkan log check-out.',
            'resolved_by' => $admin?->id,
            'resolved_at' => now()->subHours(4),
            'created_at' => now()->subHours(20),
            'updated_at' => now()->subHours(4),
        ]);
    }
}
