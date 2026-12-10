<?php

namespace App\Http\Controllers\Worker;

use App\Enums\TaskPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Models\TaskPayment;
use App\Models\TaskReview;
use App\Notifications\PlatformNotification;
use App\Services\LatePenaltyCalculator;
use App\Services\RatingService;
use App\Services\TaskStartReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TaskApplicationController extends Controller
{
    public function index(Request $request): Response
    {
        $worker = $request->user();

        abort_unless(
            $worker !== null && $worker->role === 'worker',
            403
        );

        TaskStartReminderService::sendDueReminders($worker);

        $rawApplications = TaskApplication::query()
            ->where('worker_id', $worker->id)
            ->with([
                'task.business',
                'payment',
            ])
            ->latest('created_at')
            ->get();

        $applications = $rawApplications
            ->map(fn (TaskApplication $application): array => [
                'id' => $application->id,
                'taskTitle' => $application->task->title,
                'businessName' => $application->task->business->name,
                'taskLatitude' => $application->task->getRawOriginal('latitude') === null
                    ? null
                    : (float) $application->task->getRawOriginal('latitude'),
                'taskLongitude' => $application->task->getRawOriginal('longitude') === null
                    ? null
                    : (float) $application->task->getRawOriginal('longitude'),
                'baseWage' => (int) ($application->payment?->base_wage > 0 ? $application->payment->base_wage : ($application->task->wage_amount ?? 0)),
                'lateMinutes' => (int) ($application->payment->late_minutes ?? 0),
                'latePenaltyPercent' => (int) ($application->payment->late_penalty_percent ?? 0),
                'latePenaltyAmount' => (int) ($application->payment->late_penalty_amount ?? 0),
                'wageAmount' => $application->payment->amount
                    ?? (int) $application->task->wage_amount,
                'endsAtIso' => $application->task->ends_at?->toIso8601String(),
                'endsAtLabel' => $application->task->ends_at?->format('d/m/Y H:i'),
                'startsAtIso' => $application->task->starts_at?->toIso8601String(),
                'startsAtLabel' => $application->task->starts_at?->format('d/m/Y H:i'),
                'paymentStatus' => $application->payment?->status,
                'paidAt' => $application->payment?->paid_at
                    ?->format('d/m/Y H:i'),
                'status' => $application->status,
                'appliedAt' => $application->created_at
                    ?->format('d/m/Y H:i'),
                'reviewNotes' => $application->review_notes ?? null,
                'reviewedAt' => $application->reviewed_at
                    ? Carbon::parse($application->reviewed_at)->format('d/m/Y H:i')
                    : null,
                'checkedInAt' => $application->checked_in_at
                    ?->format('d/m/Y H:i'),
                'checkedInIso' => $application->checked_in_at
                    ?->toIso8601String(),
                'checkedOutAt' => $application->checked_out_at
                    ?->format('d/m/Y H:i'),
                'checkedOutIso' => $application->checked_out_at
                    ?->toIso8601String(),
                'proofPhotoUrl' => $application->proof_photo_path
                    ? Storage::url($application->proof_photo_path)
                    : null,
                'activityNotes' => $application->activity_notes,
                'proofSubmittedAt' => $application->proof_submitted_at
                    ?->format('d/m/Y H:i'),
            ])
            ->values()
            ->all();

        return Inertia::render('worker/applications/index', [
            'applications' => $applications,
        ]);
    }

    public function store(
        Request $request,
        Task $task
    ): RedirectResponse {
        $worker = $request->user();

        abort_unless(
            $worker !== null && $worker->role === 'worker',
            403
        );

        $validated = $request->validate([
            'applicant_note' => [
                'required',
                'string',
                'min:10',
                'max:500',
            ],
            'qualification_document' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
            'schedule_confirmed' => [
                'accepted',
            ],
        ], [
            'applicant_note.required' => 'Pesan pengajuan wajib diisi.',
            'applicant_note.min' => 'Pesan pengajuan minimal terdiri dari 10 karakter.',
            'applicant_note.max' => 'Pesan pengajuan maksimal 500 karakter.',
            'qualification_document.mimes' => 'Dokumen pendukung harus berformat JPG, JPEG, PNG, atau PDF.',
            'qualification_document.max' => 'Ukuran dokumen pendukung maksimal 5 MB.',
            'schedule_confirmed.accepted' => 'Wajib menyetujui kesanggupan jadwal dan persyaratan pekerjaan.',
        ]);

        $qualificationDocPath = null;
        if ($request->hasFile('qualification_document')) {
            $qualificationDocPath = $request->file('qualification_document')->store(
                'application-documents',
                'public'
            );
        }

        $createdApplication = null;

        DB::transaction(function () use ($worker, $task, $validated, $qualificationDocPath, &$createdApplication): void {
            $lockedTask = Task::query()
                ->with('business.user')
                ->lockForUpdate()
                ->findOrFail($task->id);

            $isAvailable =
                $lockedTask->getRawOriginal('status') === 'published'
                && $lockedTask->published_at !== null
                && $lockedTask->application_deadline !== null
                && Carbon::parse($lockedTask->application_deadline)->isFuture()
                && $lockedTask->business?->user?->verification_status === 'approved';

            abort_unless($isAvailable, 404);

            $alreadyApplied = TaskApplication::query()
                ->where('task_id', $lockedTask->id)
                ->where('worker_id', $worker->id)
                ->exists();

            if ($alreadyApplied) {
                throw ValidationException::withMessages([
                    'application' => 'Kamu sudah pernah melamar tugas ini.',
                ]);
            }

            $quota = (int) $lockedTask->worker_quota;
            $acceptedCount = TaskApplication::query()
                ->where('task_id', $lockedTask->id)
                ->where('status', 'accepted')
                ->count();

            $remainingQuota = max(0, $quota - $acceptedCount);

            if ($quota < 1 || $remainingQuota <= 0) {
                throw ValidationException::withMessages([
                    'application' => 'Maaf, kuota pekerja untuk tugas ini sudah penuh. Silakan mencari tugas lainnya.',
                ]);
            }

            $createdApplication = TaskApplication::query()->create([
                'task_id' => $lockedTask->id,
                'worker_id' => $worker->id,
                'status' => 'pending',
                'applicant_note' => $validated['applicant_note'],
                'message' => $validated['applicant_note'],
                'qualification_document_path' => $qualificationDocPath,
                'schedule_confirmed' => true,
            ]);
        }, 3);

        ActivityLog::record(
            category: 'system',
            title: 'Lamaran tugas dikirim',
            description: "{$worker->name} mengirim lamaran untuk tugas \"{$task->title}\"",
            actor: $worker,
            subject: $createdApplication ?? $task,
            isSensitive: false,
            metadata: [
                'tugas' => $task->title,
                'status' => 'pending',
            ],
            ipAddress: $request->ip(),
        );

        $task->loadMissing('business.user');
        PlatformNotification::sendToUser(
            user: $task->business->user,
            type: 'application',
            title: 'Pelamar baru masuk',
            message: "{$worker->name} melamar pada tugas \"{$task->title}\".",
            url: '/employer/applications',
        );

        return to_route('worker.tasks.show', $task)->with(
            'success',
            'Lamaran berhasil dikirim dan menunggu seleksi UMKM.'
        );
    }

    public function checkIn(
        Request $request,
        TaskApplication $application
    ): RedirectResponse {
        $worker = $request->user();

        abort_unless(
            $worker !== null
                && $worker->role === 'worker'
                && $application->worker_id === $worker->id
                && $application->status === 'accepted',
            403
        );

        $application->loadMissing('task');
        $startsAt = $application->task->starts_at;
        if ($startsAt !== null) {
            $now = now();
            $allowedFrom = $startsAt->copy()->subMinutes(30);
            $isAllowedSchedule = ($now->isSameDay($startsAt) || $now->greaterThan($startsAt))
                && $now->greaterThanOrEqualTo($allowedFrom);

            if (! $isAllowedSchedule) {
                throw ValidationException::withMessages([
                    'attendance' => "Check-in belum dibuka. Jadwal mulai kerja: {$startsAt->format('d/m/Y H:i')} (dibuka maksimal 30 menit sebelumnya pada hari pelaksanaan).",
                ]);
            }
        }

        if ($application->checked_in_at === null) {
            $application->update([
                'checked_in_at' => now(),
            ]);
        }

        return back()->with('success', 'Check-in berhasil dicatat.');
    }

    public function checkOut(
        Request $request,
        TaskApplication $application
    ): RedirectResponse {
        $worker = $request->user();

        abort_unless(
            $worker !== null
                && $worker->role === 'worker'
                && $application->worker_id === $worker->id
                && $application->status === 'accepted',
            403
        );

        $application->loadMissing('task');
        $startsAt = $application->task->starts_at;
        if ($startsAt !== null) {
            $now = now();
            $allowedFrom = $startsAt->copy()->subMinutes(30);
            $isAllowedSchedule = ($now->isSameDay($startsAt) || $now->greaterThan($startsAt))
                && $now->greaterThanOrEqualTo($allowedFrom);

            if (! $isAllowedSchedule) {
                throw ValidationException::withMessages([
                    'attendance' => "Check-in belum dibuka. Jadwal mulai kerja: {$startsAt->format('d/m/Y H:i')} (dibuka maksimal 30 menit sebelumnya pada hari pelaksanaan).",
                ]);
            }
        }

        if ($application->checked_in_at === null) {
            throw ValidationException::withMessages([
                'attendance' => 'Lakukan Check-in terlebih dahulu sebelum Check-out.',
            ]);
        }

        if ($application->checked_out_at === null) {
            $application->update([
                'checked_out_at' => now(),
            ]);
        }

        return back()->with('success', 'Check-out berhasil dicatat.');
    }

    public function submitProof(
        Request $request,
        TaskApplication $application
    ): RedirectResponse {
        $worker = $request->user();

        abort_unless(
            $worker !== null
                && $worker->role === 'worker'
                && $application->worker_id === $worker->id
                && $application->status === 'accepted',
            403
        );

        if ($application->checked_in_at === null) {
            throw ValidationException::withMessages([
                'proof_photo' => 'Anda harus melakukan Check-in terlebih dahulu sebelum mengirim bukti penyelesaian tugas.',
            ]);
        }

        $validated = $request->validate([
            'proof_photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'activity_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'proof_photo.required' => 'Foto bukti hasil kerja wajib diunggah.',
            'proof_photo.image' => 'File bukti harus berupa gambar.',
            'proof_photo.mimes' => 'Format foto harus JPG atau PNG.',
            'proof_photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        if ($application->proof_photo_path) {
            Storage::disk('public')->delete($application->proof_photo_path);
        }

        $path = $request->file('proof_photo')->store('task-proofs', 'public');

        $submittedAt = now();

        $application->update([
            'checked_in_at' => $application->checked_in_at ?? $submittedAt,
            'checked_out_at' => $application->checked_out_at ?? $submittedAt,
            'proof_photo_path' => $path,
            'activity_notes' => $validated['activity_notes'] ?? null,
            'proof_submitted_at' => $submittedAt,
        ]);

        $application->loadMissing('task.business.user', 'payment');

        $payment = $application->payment;
        if (
            $payment instanceof TaskPayment
            && in_array($payment->status, [
                TaskPaymentStatus::Pending->value,
                TaskPaymentStatus::PendingEmployerTransfer->value,
                TaskPaymentStatus::Rejected->value,
            ], true)
        ) {
            $penalty = LatePenaltyCalculator::calculate(
                (int) ($application->task->wage_amount ?? $payment->base_wage ?? $payment->amount),
                $application->task->ends_at,
                $submittedAt,
            );

            $payment->update([
                'base_wage' => $penalty['base_wage'],
                'late_minutes' => $penalty['late_minutes'],
                'late_penalty_percent' => $penalty['late_penalty_percent'],
                'late_penalty_amount' => $penalty['late_penalty_amount'],
                'amount' => $penalty['net_wage'],
                'admin_fee' => $penalty['admin_fee'],
                'total_paid_by_employer' => $penalty['total_paid_by_employer'],
            ]);
        }

        $taskTitle = $application->task->title;
        ActivityLog::record(
            category: 'system',
            title: 'Bukti kerja dikirim',
            description: "{$worker->name} mengirim bukti penyelesaian tugas \"{$taskTitle}\"",
            actor: $worker,
            subject: $application,
            isSensitive: false,
            metadata: [
                'tugas' => $taskTitle,
            ],
            ipAddress: $request->ip(),
        );

        PlatformNotification::sendToUser(
            user: $application->task->business->user,
            type: 'proof',
            title: 'Bukti kerja dikirim',
            message: "{$worker->name} mengunggah bukti penyelesaian untuk tugas \"{$taskTitle}\".",
            url: "/employer/tasks/{$application->task_id}/applications",
        );

        return back()->with('success', 'Bukti penyelesaian tugas berhasil dikirim ke UMKM.');
    }

    public function storeReview(
        Request $request,
        TaskApplication $application
    ): RedirectResponse {
        $worker = $request->user();

        abort_unless(
            $worker !== null
                && $worker->role === 'worker'
                && (int) $application->worker_id === (int) $worker->id
                && $application->status === 'accepted',
            403
        );

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Rating bintang wajib dipilih.',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
        ]);

        $application->loadMissing('task.business', 'payment');

        $allowedPaymentStatuses = [
            TaskPaymentStatus::PendingAdminValidation->value,
            TaskPaymentStatus::ValidatedByAdmin->value,
            ...TaskPaymentStatus::settledValues(),
        ];

        if (! in_array($application->payment?->status, $allowedPaymentStatuses, true)) {
            throw ValidationException::withMessages([
                'review' => 'Ulasan hanya dapat diberikan setelah pekerjaan disetujui atau pembayaran diproses.',
            ]);
        }

        $business = $application->task->business;
        abort_if($business === null, 404);

        DB::transaction(function () use ($application, $worker, $business, $validated): void {
            $lockedApp = TaskApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            $alreadyReviewed = $lockedApp->worker_rated_at !== null
                || TaskReview::query()
                    ->where('task_application_id', $lockedApp->id)
                    ->where('reviewer_role', 'worker')
                    ->exists();

            if ($alreadyReviewed) {
                throw ValidationException::withMessages([
                    'review' => 'Anda sudah memberikan ulasan untuk tugas ini.',
                ]);
            }

            TaskReview::query()->create([
                'task_application_id' => $lockedApp->id,
                'task_id' => $lockedApp->task_id,
                'reviewer_id' => $worker->id,
                'reviewee_id' => $business->user_id,
                'reviewer_role' => 'worker',
                'rating' => (int) $validated['rating'],
                'comment' => isset($validated['comment']) && trim((string) $validated['comment']) !== ''
                    ? trim((string) $validated['comment'])
                    : null,
            ]);

            $lockedApp->update([
                'worker_rated_at' => now(),
            ]);

            RatingService::recalculateForUser((int) $business->user_id, 'worker');
        }, 3);

        ActivityLog::record(
            category: 'system',
            title: 'Pekerja memberi rating UMKM',
            description: "{$worker->name} memberi rating {$validated['rating']}/5 untuk UMKM {$business->name}",
            actor: $worker,
            subject: $application,
            isSensitive: false,
            metadata: [
                'rating' => (int) $validated['rating'],
                'umkm' => $business->name,
                'tugas' => $application->task->title,
            ],
            ipAddress: $request->ip(),
        );

        return back()->with('success', 'Terima kasih! Ulasan Anda untuk UMKM berhasil disimpan.');
    }
}
