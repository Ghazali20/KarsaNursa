<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Task;
<<<<<<< HEAD
use App\Models\User;
use App\Services\ActivityLogger;
=======
use App\Notifications\PlatformNotification;
>>>>>>> a7f58c2 (feat: add escrow payment flow, worker payout bank details, multi-worker quota handling, and account notifications)
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TaskReviewController extends Controller
{
    /**
     * Menampilkan daftar tugas yang pernah diajukan kepada admin.
     *
     * Data lama tetap dikirim. Properti tambahan mendukung
     * tampilan Manajemen Tugas dan popup Tinjau Detail.
     */
    public function index(): Response
    {
        $reviewableStatuses = [
            TaskStatus::PendingReview->value,
            TaskStatus::Published->value,
            TaskStatus::Rejected->value,
        ];

        $tasks = Task::query()
            ->whereIn('status', $reviewableStatuses)
            ->with([
                'business.user',
                'reviewer',
            ])
            ->orderByRaw(
                "CASE WHEN status = 'pending_review' THEN 0 ELSE 1 END"
            )
            ->latest('submitted_at')
            ->get()
            ->map(fn (Task $task): array => [
                // ====================================
                // PROPERTI LAMA
                // ====================================

                'id' => $task->id,
                'title' => $task->title,
                'category' => $task->category,
                'status' => $task->status,
                'statusLabel' => TaskStatus::tryFrom($task->status)?->label()
                    ?? ucfirst($task->status),

                'businessName' => $task->business->name,
                'employerName' => $task->business->user->name,

                'wageAmount' => (int) $task->wage_amount,
                'workerQuota' => (int) $task->worker_quota,

                'submittedAt' => $task->submitted_at?->format('d/m/Y H:i'),
                'reviewedAt' => $task->reviewed_at?->format('d/m/Y H:i'),

                'reviewerName' => $task->reviewer?->name,
                'adminNote' => $task->admin_note,

                // ====================================
                // DATA TAMBAHAN UNTUK FIGMA
                // ====================================

                'description' => $task->description,
                'requirements' => $task->requirements,
                'instructions' => $task->instructions,

                'businessEmail' => $task->business->user->email,
                'employerEmail' => $task->business->user->email,

                'location' => $task->location_address,
                'locationAddress' => $task->location_address,

                'wage' => (int) $task->wage_amount,

                'latitude' => (string) $task->latitude,
                'longitude' => (string) $task->longitude,

                'attendanceRadiusMeters' => (int) $task->attendance_radius_meters,

                'applicationDeadline' => $task->application_deadline?->toIso8601String(),

                'startsAt' => $task->starts_at?->toIso8601String(),
                'endsAt' => $task->ends_at?->toIso8601String(),

                'createdAt' => $task->created_at?->toIso8601String(),
                'updatedAt' => $task->updated_at?->toIso8601String(),

                'submittedAtIso' => $task->submitted_at?->toIso8601String(),

                'reviewedAtIso' => $task->reviewed_at?->toIso8601String(),

                'reviewNotes' => $task->admin_note,
            ])
            ->values()
            ->all();

        $base = fn () => Task::query()
            ->whereIn('status', $reviewableStatuses);

        $pendingReview = $base()
            ->where('status', TaskStatus::PendingReview->value)
            ->count();

        return Inertia::render('admin/tasks/index', [
            'stats' => [
                // ====================================
                // STATISTIK LAMA
                // ====================================

                'pendingReview' => $pendingReview,

                'published' => $base()
                    ->where('status', TaskStatus::Published->value)
                    ->count(),

                'rejected' => $base()
                    ->where('status', TaskStatus::Rejected->value)
                    ->count(),

                // ====================================
                // STATISTIK BARU UNTUK FIGMA
                // ====================================

                'pending' => $pendingReview,
                'pendingTasks' => $pendingReview,

                'approvedToday' => $base()
                    ->where('status', TaskStatus::Published->value)
                    ->whereDate('reviewed_at', today())
                    ->count(),

                'rejectedToday' => $base()
                    ->where('status', TaskStatus::Rejected->value)
                    ->whereDate('reviewed_at', today())
                    ->count(),
            ],

            'tasks' => $tasks,
        ]);
    }

    /**
     * Menampilkan informasi lengkap tugas untuk ditinjau.
     *
     * Route lama tetap tersedia.
     * Popup pada index.tsx dapat menggunakan data yang
     * sudah dikirim tanpa harus membuka URL terpisah.
     */
    public function show(Task $task): Response
    {
        abort_unless(
            in_array(
                $task->status,
                [
                    TaskStatus::PendingReview->value,
                    TaskStatus::Published->value,
                    TaskStatus::Rejected->value,
                ],
                true,
            ),
            404
        );

        $task->load([
            'business.user',
            'reviewer',
        ]);

        return Inertia::render('admin/tasks/show', [
            'task' => [
                // ====================================
                // PROPERTI LAMA
                // ====================================

                'id' => $task->id,
                'title' => $task->title,
                'category' => $task->category,
                'description' => $task->description,
                'requirements' => $task->requirements,
                'instructions' => $task->instructions,

                'locationAddress' => $task->location_address,
                'latitude' => (string) $task->latitude,
                'longitude' => (string) $task->longitude,

                'attendanceRadiusMeters' => (int) $task->attendance_radius_meters,

                'applicationDeadline' => $task->application_deadline?->toIso8601String(),

                'startsAt' => $task->starts_at?->toIso8601String(),
                'endsAt' => $task->ends_at?->toIso8601String(),

                'workerQuota' => (int) $task->worker_quota,
                'wageAmount' => (int) $task->wage_amount,

                'status' => $task->status,

                'statusLabel' => TaskStatus::tryFrom($task->status)?->label()
                    ?? ucfirst($task->status),

                'businessName' => $task->business->name,
                'employerName' => $task->business->user->name,
                'employerEmail' => $task->business->user->email,

                'submittedAt' => $task->submitted_at?->toIso8601String(),

                'reviewedAt' => $task->reviewed_at?->toIso8601String(),

                'reviewerName' => $task->reviewer?->name,
                'adminNote' => $task->admin_note,

                // ====================================
                // PROPERTI POPUP FIGMA
                // ====================================

                'businessEmail' => $task->business->user->email,
                'location' => $task->location_address,
                'wage' => (int) $task->wage_amount,

                'createdAt' => $task->created_at?->toIso8601String(),

                'updatedAt' => $task->updated_at?->toIso8601String(),

                'reviewNotes' => $task->admin_note,
            ],
        ]);
    }

    /**
     * Menyetujui tugas dan memublikasikannya kepada pekerja.
     */
    public function approve(
        Request $request,
        Task $task
    ): RedirectResponse {
        $admin = $request->user();

        $this->decide(
            task: $task,
<<<<<<< HEAD
            admin: $request->user(),
=======
            adminId: (int) $admin->id,
>>>>>>> f41ae4a6bbc90987bd6e36b448549f05b1d464df
            decision: TaskStatus::Published,
            adminNote: null,
        );

        ActivityLog::record(
            category: 'moderation',
            title: 'Tugas disetujui',
            description: "{$admin->name} menyetujui publikasi tugas \"{$task->title}\"",
            actor: $admin,
            subject: $task,
            isSensitive: true,
            metadata: [
                'status_sebelum' => 'pending_review',
                'status_sesudah' => TaskStatus::Published->value,
                'judul_tugas' => $task->title,
            ],
            ipAddress: $request->ip(),
        );

        $task->loadMissing('business.user');
        PlatformNotification::sendToUser(
            user: $task->business->user,
            type: 'moderation',
            title: 'Tugas disetujui & dipublikasikan',
            message: "Tugas \"{$task->title}\" telah disetujui Admin dan kini tampil ke pencari kerja.",
            url: '/employer/tasks',
        );

        return to_route('admin.tasks.index')->with(
            'success',
            'Tugas berhasil disetujui dan telah dipublikasikan kepada pekerja.'
        );
    }

    /**
     * Menolak tugas beserta alasan yang dapat dibaca UMKM.
     *
     * admin_note tetap menjadi nama utama.
     * review_notes diterima untuk kompatibilitas
     * dengan frontend Manajemen Tugas.
     */
    public function reject(
        Request $request,
        Task $task
    ): RedirectResponse {
        // Kompatibilitas dengan index.tsx Figma.
        if (
            ! $request->exists('admin_note')
            && $request->exists('review_notes')
        ) {
            $request->merge([
                'admin_note' => $request->input('review_notes'),
            ]);
        }

        // Validasi lama tetap dipertahankan.
        $validated = $request->validate([
            'admin_note' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
        ]);

        $admin = $request->user();

        $this->decide(
            task: $task,
<<<<<<< HEAD
            admin: $request->user(),
=======
            adminId: (int) $admin->id,
>>>>>>> f41ae4a6bbc90987bd6e36b448549f05b1d464df
            decision: TaskStatus::Rejected,
            adminNote: $validated['admin_note'],
        );

        ActivityLog::record(
            category: 'moderation',
            title: 'Tugas ditangguhkan',
            description: "{$admin->name} menolak publikasi tugas \"{$task->title}\"",
            actor: $admin,
            subject: $task,
            isSensitive: true,
            metadata: [
                'status_sebelum' => 'pending_review',
                'status_sesudah' => TaskStatus::Rejected->value,
                'alasan' => $validated['admin_note'],
            ],
            ipAddress: $request->ip(),
        );

        $task->loadMissing('business.user');
        PlatformNotification::sendToUser(
            user: $task->business->user,
            type: 'moderation',
            title: 'Tugas ditolak Admin',
            message: "Tugas \"{$task->title}\" ditolak: {$validated['admin_note']}",
            url: '/employer/tasks',
        );

        return to_route('admin.tasks.index')->with(
            'success',
            'Tugas berhasil ditolak. Alasan penolakan dikirim kepada UMKM.'
        );
    }

    /**
     * Memproses keputusan dengan row lock
     * untuk mencegah keputusan ganda.
     */
    private function decide(
        Task $task,
        User $admin,
        TaskStatus $decision,
        ?string $adminNote,
    ): void {
        DB::transaction(function () use (
            $task,
            $admin,
            $decision,
            $adminNote,
        ): void {
            $target = Task::query()
                ->lockForUpdate()
                ->findOrFail($task->id);

            if (
                $target->status !==
                TaskStatus::PendingReview->value
            ) {
                throw ValidationException::withMessages([
                    'task' => 'Tugas ini sudah diproses. Muat ulang halaman.',
                ]);
            }

            // Simpan status awal sebelum perubahan.
            $oldStatus = $target->status;

            $reviewedAt = now();

            $target->update([
                'status' => $decision->value,
                'reviewed_by' => $admin->id,
                'reviewed_at' => $reviewedAt,

                'published_at' => $decision === TaskStatus::Published
                        ? $reviewedAt
                        : null,

                'admin_note' => $decision === TaskStatus::Rejected
                        ? $adminNote
                        : null,
            ]);
            // Catat aktivitas moderasi tugas.
            ActivityLogger::log(
                $admin,
                $decision === TaskStatus::Published
                    ? 'task_approved'
                    : 'task_rejected',
                "Admin {$admin->name} {$decision->value} tugas {$target->title}.",
                $target,
                [
                    'status' => $oldStatus,
                ],
                [
                    'status' => $target->status,
                ]
            );
        });
    }
}
