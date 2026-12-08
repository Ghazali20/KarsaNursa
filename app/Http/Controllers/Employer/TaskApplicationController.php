<?php

namespace App\Http\Controllers\Employer;

use App\Enums\TaskPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Models\TaskPayment;
use App\Models\TaskReview;
use App\Notifications\PlatformNotification;
use App\Notifications\TaskApplicationRejected;
use App\Services\LatePenaltyCalculator;
use App\Services\RatingService;
use BackedEnum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TaskApplicationController extends Controller
{
    /**
     * Menampilkan lamaran untuk satu tugas UMKM.
     */
    public function index(Request $request, Task $task): Response
    {
        $business = $request->user()->business;

        abort_if(
            $business === null,
            403,
            'Profil usaha belum tersedia.'
        );

        // UMKM hanya dapat melihat tugas miliknya sendiri.
        abort_unless(
            (int) $task->business_id === (int) $business->id,
            403
        );

        // Periksa apakah kolom catatan tersedia.
        $hasReviewNotes = Schema::hasColumn(
            'task_applications',
            'review_notes'
        );

        $applications = $task->applications()
            ->with(['worker:id,name,email,phone,verification_status', 'worker.workerProfile', 'payment', 'reviews'])
            ->latest('id')
            ->get()
            ->map(function (TaskApplication $application) use ($hasReviewNotes, $task): array {
                $worker = $application->worker;
                $profile = $worker?->workerProfile;
                $completed = TaskApplication::query()
                    ->where('worker_id', $application->worker_id)
                    ->whereIn('status', ['accepted', 'completed'])
                    ->whereHas('payment', fn ($q) => $q->whereIn('status', TaskPaymentStatus::settledValues()))
                    ->count();

                $rawSkills = $profile?->skills;
                if (is_array($rawSkills) && count($rawSkills) > 0) {
                    $skills = $rawSkills;
                } else {
                    $skills = ['Ketelitian', 'Operasional', 'Kerja Tim'];
                }

                return [
                    'id' => $application->id,
                    'status' => $this->statusValue($application->status),
                    'workerName' => $worker->name ?? 'Pekerja tidak tersedia',
                    'workerEmail' => $worker->email ?? '-',
                    'workerPhone' => $worker->phone ?? '-',
                    'isVerified' => $worker->verification_status === 'approved',
                    'rating' => ($profile->rating_count ?? 0) > 0
                        ? number_format((float) $profile->rating_avg, 1)
                        : '0.0',
                    'ratingCount' => (int) ($profile->rating_count ?? 0),
                    'completedTasks' => $completed,
                    'skills' => $skills,
                    'appliedAt' => $application->created_at?->format('d/m/Y H:i'),
                    'appliedAtHuman' => $application->created_at ? 'Diajukan '.$application->created_at->diffForHumans() : 'Baru saja',
                    'applicantNote' => $application->applicant_note ?? $application->message ?? null,
                    'qualificationDocumentUrl' => $application->qualification_document_path
                        ? Storage::url($application->qualification_document_path)
                        : null,
                    'reviewNotes' => $hasReviewNotes ? $application->review_notes : null,
                    'reviewedAt' => $application->reviewed_at
                        ? Carbon::parse($application->reviewed_at)->format('d/m/Y H:i')
                        : null,
                    'checkedInAt' => $application->checked_in_at?->format('d/m/Y H:i'),
                    'checkedOutAt' => $application->checked_out_at?->format('d/m/Y H:i'),
                    'proofPhotoUrl' => $application->proof_photo_path
                        ? Storage::url($application->proof_photo_path)
                        : null,
                    'activityNotes' => $application->activity_notes,
                    'proofSubmittedAt' => $application->proof_submitted_at?->format('d/m/Y H:i'),
                    'employerRatedAt' => $application->employer_rated_at?->format('d/m/Y H:i'),
                    'employerReview' => (function () use ($application): ?array {
                        $review = $application->reviews->firstWhere('reviewer_role', 'employer');
                        if (! $review instanceof TaskReview) {
                            return null;
                        }

                        return [
                            'rating' => (int) $review->rating,
                            'comment' => $review->comment,
                        ];
                    })(),
                    'payment' => (function () use ($application, $task): array {
                        $payment = $application->payment;
                        $status = $payment->status ?? TaskPaymentStatus::PendingEmployerTransfer->value;
                        $baseWage = (int) ($task->wage_amount ?? $payment->base_wage ?? $payment->amount ?? 0);

                        $useLivePenalty = $payment === null || in_array($status, [
                            TaskPaymentStatus::Pending->value,
                            TaskPaymentStatus::PendingEmployerTransfer->value,
                            TaskPaymentStatus::Rejected->value,
                        ], true);

                        if ($useLivePenalty) {
                            $calc = LatePenaltyCalculator::calculate(
                                $baseWage,
                                $task->ends_at,
                                $application->proof_submitted_at,
                            );
                            $amount = $calc['net_wage'];
                            $adminFee = $calc['admin_fee'];
                            $totalPaid = $calc['total_paid_by_employer'];
                            $lateMinutes = $calc['late_minutes'];
                            $latePenaltyPercent = $calc['late_penalty_percent'];
                            $latePenaltyAmount = $calc['late_penalty_amount'];
                            $isLate = $calc['is_late'];
                            $lateDurationLabel = $calc['late_duration_label'];
                        } else {
                            $storedBase = (int) ($payment->base_wage > 0 ? $payment->base_wage : $payment->amount);
                            $amount = (int) $payment->amount;
                            $adminFee = $payment->admin_fee > 0
                                ? (int) $payment->admin_fee
                                : TaskPaymentStatus::calculateAdminFee($amount);
                            $totalPaid = $payment->total_paid_by_employer > 0
                                ? (int) $payment->total_paid_by_employer
                                : $amount + $adminFee;
                            $baseWage = $storedBase;
                            $lateMinutes = (int) $payment->late_minutes;
                            $latePenaltyPercent = (int) $payment->late_penalty_percent;
                            $latePenaltyAmount = (int) $payment->late_penalty_amount;
                            $isLate = $lateMinutes > 0;
                            $lateDurationLabel = LatePenaltyCalculator::formatLateDuration($lateMinutes);
                        }

                        return [
                            'id' => $payment?->id,
                            'status' => $status,
                            'statusLabel' => TaskPaymentStatus::tryFrom($status)?->label() ?? $status,
                            'baseWage' => $baseWage,
                            'lateMinutes' => $lateMinutes,
                            'latePenaltyPercent' => $latePenaltyPercent,
                            'latePenaltyAmount' => $latePenaltyAmount,
                            'isLate' => $isLate,
                            'lateDurationLabel' => $lateDurationLabel,
                            'amount' => $amount,
                            'adminFee' => $adminFee,
                            'totalPaidByEmployer' => $totalPaid,
                            'employerTransferProofUrl' => $payment?->employer_transfer_proof_path
                                ? Storage::url($payment->employer_transfer_proof_path)
                                : null,
                            'validationNote' => $payment?->validation_note,
                            'paidAt' => $payment !== null
                                ? ($payment->disbursed_at ?? $payment->paid_at)?->format('d/m/Y H:i')
                                : null,
                        ];
                    })(),
                ];
            })
            ->values()
            ->all();

        // Menghitung pelamar yang diterima.
        $acceptedCount = $task->applications()
            ->where('status', 'accepted')
            ->count();

        // Menghitung pelamar yang masih pending.
        $pendingCount = $task->applications()
            ->where('status', 'pending')
            ->count();

        $quota = (int) $task->worker_quota;

        return Inertia::render(
            'employer/tasks/applications',
            [
                'task' => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'status' => $this->statusValue($task->status),
                    'workerQuota' => $task->worker_quota,
                    'wageAmount' => $task->wage_amount === null ? null : (int) $task->wage_amount,
                    'acceptedCount' => $acceptedCount,
                    'pendingCount' => $pendingCount,

                    // Tambahan untuk UI revisi dosen.
                    'isFull' => $quota > 0 && $acceptedCount >= $quota,
                    'remainingQuota' => max(0, $quota - $acceptedCount),
                ],

                'applications' => $applications,
            ]
        );
    }

    /**
     * Menerima atau menolak lamaran.
     */
    public function decide(
        Request $request,
        Task $task,
        TaskApplication $application
    ): RedirectResponse {

        // ========================================
        // 1. VALIDASI DATA KEPUTUSAN
        // ========================================

        $validated = $request->validate([
            'decision' => [
                'required',
                Rule::in(['accepted', 'rejected']),
            ],

            'review_notes' => [
                'required_if:decision,rejected',
                'nullable',
                'string',
                'min:5',
                'max:1000',
            ],

            'return_to' => [
                'nullable',
                Rule::in(['inbox']),
            ],
        ]);

        // ========================================
        // 2. MENGAMBIL PROFIL USAHA
        // ========================================

        $business = $request->user()->business;

        abort_if(
            $business === null,
            403,
            'Profil usaha belum tersedia.'
        );

        // ========================================
        // 3. VALIDASI KEPEMILIKAN TUGAS
        // ========================================

        // Tolak akses UMKM lain sebelum memeriksa struktur database.
        // Pemeriksaan ulang di dalam transaksi tetap dipertahankan.
        abort_unless(
            (int) $task->business_id === (int) $business->id,
            403,
            'Anda tidak berhak memproses lamaran tugas ini.'
        );

        // ========================================
        // 4. PERIKSA STRUKTUR DATABASE
        // ========================================

        $hasReviewNotes = Schema::hasColumn(
            'task_applications',
            'review_notes'
        );

        // Penolakan harus menyimpan alasannya.
        // Jangan diam-diam menghilangkan catatan.
        if (
            $validated['decision'] === 'rejected'
            && ! $hasReviewNotes
        ) {
            throw ValidationException::withMessages([
                'application' => 'Kolom review_notes belum tersedia pada database. '.
                    'Jalankan migration penambahan kolom terlebih dahulu.',
            ]);
        }

        // Revisi dosen: notifikasi penolakan wajib tersimpan.
        // Pastikan tabel notifications telah dibuat.
        if (! Schema::hasTable('notifications')) {
            throw ValidationException::withMessages([
                'application' => 'Tabel notifications belum tersedia. '.
                    'Jalankan migration notifikasi Laravel terlebih dahulu.',
            ]);
        }

        // ========================================
        // 4. PROSES SELEKSI PELAMAR
        // ========================================

        DB::transaction(function () use (
            $request,
            $task,
            $application,
            $business,
            $validated,
            $hasReviewNotes
        ): void {

            // Mengunci tugas selama proses seleksi.
            // Semua keputusan pada tugas yang sama harus
            // mengikuti urutan penguncian ini.
            $lockedTask = Task::query()
                ->lockForUpdate()
                ->findOrFail($task->id);

            // ========================================
            // 5. VALIDASI KEPEMILIKAN TUGAS
            // ========================================

            abort_unless(
                (int) $lockedTask->business_id
                    === (int) $business->id,
                403
            );

            // ========================================
            // 6. VALIDASI LAMARAN
            // ========================================

            $lockedApplication = TaskApplication::query()
                ->whereKey($application->id)
                ->where('task_id', $lockedTask->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Lamaran hanya dapat diproses sekali.
            if ($this->statusValue($lockedApplication->status) !== 'pending') {
                throw ValidationException::withMessages([
                    'application' => 'Lamaran ini sudah diproses sebelumnya.',
                ]);
            }

            // ========================================
            // 7. VALIDASI PENERIMAAN
            // ========================================

            // Kuota tugas yang ditetapkan UMKM.
            $quota = (int) $lockedTask->worker_quota;

            if ($validated['decision'] === 'accepted') {

                if (! in_array($this->statusValue($lockedTask->status), ['published', 'open', 'in_progress'], true)) {
                    throw ValidationException::withMessages([
                        'application' => 'Tugas ini belum dipublikasikan atau kuotanya sudah penuh.',
                    ]);
                }

                if (
                    $lockedTask->ends_at !== null
                    && Carbon::parse($lockedTask->ends_at)->isPast()
                ) {
                    throw ValidationException::withMessages([
                        'application' => 'Pekerjaan ini sudah berakhir.',
                    ]);
                }

                // ========================================
                // 8. PERIKSA KUOTA PEKERJA
                // ========================================

                $acceptedCount = TaskApplication::query()
                    ->where('task_id', $lockedTask->id)
                    ->where('status', 'accepted')
                    ->count();

                if (
                    $quota < 1
                    || $acceptedCount >= $quota
                ) {
                    throw ValidationException::withMessages([
                        'application' => 'Kuota pekerja untuk tugas ini sudah penuh.',
                    ]);
                }
            }

            // ========================================
            // 9. SIMPAN KEPUTUSAN
            // ========================================

            $updateData = [
                'status' => $validated['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ];

            // Hanya menyimpan catatan jika kolom tersedia.
            if ($hasReviewNotes) {
                $updateData['review_notes'] =
                    $validated['decision'] === 'rejected'
                    ? $validated['review_notes']
                    : null;
            }

            $lockedApplication->update($updateData);

            if ($validated['decision'] === 'accepted') {
                // ========================================
                // 10. CATAT PEMBAYARAN (TETAP ADA)
                // ========================================

                $wageAmount = (int) $lockedTask->wage_amount;
                $adminFee = TaskPaymentStatus::calculateAdminFee($wageAmount);

                $lockedApplication->payment()->create([
                    'base_wage' => $wageAmount,
                    'late_minutes' => 0,
                    'late_penalty_percent' => 0,
                    'late_penalty_amount' => 0,
                    'amount' => $wageAmount,
                    'admin_fee' => $adminFee,
                    'total_paid_by_employer' => $wageAmount + $adminFee,
                    'status' => TaskPaymentStatus::PendingEmployerTransfer->value,
                    'paid_at' => null,
                ]);

                // ========================================
                // 11. CEK APAKAH KUOTA BARU SAJA PENUH
                // ========================================

                // Hitung ulang setelah status lamaran diubah.
                $newAcceptedCount = $lockedTask->applications()
                    ->where('status', 'accepted')
                    ->count();

                if ($newAcceptedCount >= $quota) {
                    // Ketika kuota pekerja terpenuhi, status tugas beralih ke in_progress (Berlangsung).
                    // Status 'completed' hanya terjadi setelah pekerja mengunggah bukti & check-out.
                    $lockedTask->update([
                        'status' => 'in_progress',
                    ]);

                    // ====================================
                    // 12. AUTO-REJECT PELAMAR SISA
                    // ====================================

                    $pendingApplications = TaskApplication::query()
                        ->where('task_id', $lockedTask->id)
                        ->where('status', 'pending')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    $autoRejectReason =
                        'Lamaran otomatis ditolak karena kuota pekerja '
                        .'untuk tugas ini sudah terpenuhi.';

                    foreach ($pendingApplications as $pendingApplication) {
                        $autoRejectData = [
                            'status' => 'rejected',
                            'reviewed_by' => $request->user()->id,
                            'reviewed_at' => now(),
                        ];

                        if ($hasReviewNotes) {
                            $autoRejectData['review_notes'] = $autoRejectReason;
                        }

                        $pendingApplication->update($autoRejectData);

                        // Notifikasi disimpan ke DB pada transaksi
                        // yang sama agar tidak kehilangan pesan.
                        $pendingApplication->worker?->notify(
                            new TaskApplicationRejected(
                                taskId: (int) $lockedTask->id,
                                applicationId: (int) $pendingApplication->id,
                                taskTitle: (string) $lockedTask->title,
                                reason: $autoRejectReason,
                                automatic: true,
                            )
                        );
                    }
                }
            } else {
                // ========================================
                // 13. NOTIFIKASI PENOLAKAN MANUAL
                // ========================================

                $manualRejectReason = (string) $validated['review_notes'];

                $lockedApplication->worker?->notify(
                    new TaskApplicationRejected(
                        taskId: (int) $lockedTask->id,
                        applicationId: (int) $lockedApplication->id,
                        taskTitle: (string) $lockedTask->title,
                        reason: $manualRejectReason,
                        automatic: false,
                    )
                );
            }
        }, 3);

        $employer = $request->user();
        $application->loadMissing('worker:id,name');
        $workerName = $application->worker->name ?? 'Pekerja';
        $decisionLabel = $validated['decision'] === 'accepted' ? 'menerima' : 'menolak';

        ActivityLog::record(
            category: 'moderation',
            title: 'Status lamaran diperbarui',
            description: "{$employer->name} {$decisionLabel} lamaran {$workerName} pada tugas \"{$task->title}\"",
            actor: $employer,
            subject: $application,
            isSensitive: false,
            metadata: [
                'keputusan' => $validated['decision'],
                'pekerja' => $workerName,
                'tugas' => $task->title,
            ],
            ipAddress: $request->ip(),
        );

        // ========================================
        // 14. REDIRECT SESUAI HALAMAN ASAL
        // ========================================

        if (($validated['return_to'] ?? null) === 'inbox') {
            return to_route(
                'employer.applications.index'
            )->with(
                'success',
                'Keputusan seleksi pelamar berhasil disimpan.'
            );
        }

        return to_route(
            'employer.tasks.applications.index',
            $task
        )->with(
            'success',
            'Keputusan seleksi pelamar berhasil disimpan.'
        );
    }

    /**
     * Menyetujui hasil pekerjaan dan mencatat pencairan upah.
     */
    public function approveWork(
        Request $request,
        Task $task,
        TaskApplication $application
    ): RedirectResponse {
        $business = $request->user()->business;

        abort_if(
            $business === null,
            403,
            'Profil usaha belum tersedia.'
        );

        abort_unless(
            (int) $task->business_id === (int) $business->id,
            403
        );

        abort_unless(
            (int) $application->task_id === (int) $task->id,
            404
        );

        $validated = $request->validate([
            'transfer_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review_comment' => ['nullable', 'string', 'max:1000'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'transfer_proof.required' => 'Bukti transfer ke rekening Admin wajib diunggah.',
            'transfer_proof.mimes' => 'Format bukti transfer harus JPG, PNG, atau PDF.',
            'transfer_proof.max' => 'Ukuran file bukti maksimal 5 MB.',
            'rating.required' => 'Rating bintang untuk pekerja wajib dipilih.',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
        ]);

        $storedProofPath = $validated['transfer_proof']->store('payment-proofs/employer', 'public');
        $proofPath = is_string($storedProofPath) ? $storedProofPath : null;

        $savedPayment = null;

        DB::transaction(function () use ($application, $task, $request, $proofPath, $validated, &$savedPayment): void {
            $lockedApp = TaskApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            abort_unless(
                $this->statusValue($lockedApp->status) === 'accepted',
                422,
                'Upah hanya dapat disetujui untuk pelamar yang telah diterima.'
            );

            $penalty = LatePenaltyCalculator::calculate(
                (int) $task->wage_amount,
                $task->ends_at,
                $lockedApp->proof_submitted_at,
            );

            $payment = TaskPayment::query()
                ->where('task_application_id', $lockedApp->id)
                ->lockForUpdate()
                ->first();

            if ($payment === null) {
                $payment = TaskPayment::query()->create([
                    'task_application_id' => $lockedApp->id,
                    'base_wage' => $penalty['base_wage'],
                    'late_minutes' => $penalty['late_minutes'],
                    'late_penalty_percent' => $penalty['late_penalty_percent'],
                    'late_penalty_amount' => $penalty['late_penalty_amount'],
                    'amount' => $penalty['net_wage'],
                    'admin_fee' => $penalty['admin_fee'],
                    'total_paid_by_employer' => $penalty['total_paid_by_employer'],
                    'employer_transfer_proof_path' => $proofPath,
                    'status' => TaskPaymentStatus::PendingAdminValidation->value,
                    'validation_note' => null,
                ]);
            } else {
                if (in_array($payment->status, [TaskPaymentStatus::PendingAdminValidation->value, TaskPaymentStatus::ValidatedByAdmin->value, ...TaskPaymentStatus::settledValues()], true)) {
                    throw ValidationException::withMessages([
                        'payment' => 'Pembayaran untuk pekerjaan ini sedang divalidasi atau sudah diproses.',
                    ]);
                }

                $payment->update([
                    'base_wage' => $penalty['base_wage'],
                    'late_minutes' => $penalty['late_minutes'],
                    'late_penalty_percent' => $penalty['late_penalty_percent'],
                    'late_penalty_amount' => $penalty['late_penalty_amount'],
                    'amount' => $penalty['net_wage'],
                    'admin_fee' => $penalty['admin_fee'],
                    'total_paid_by_employer' => $penalty['total_paid_by_employer'],
                    'employer_transfer_proof_path' => $proofPath,
                    'status' => TaskPaymentStatus::PendingAdminValidation->value,
                    'validation_note' => null,
                ]);
            }

            $savedPayment = $payment;

            // Simpan rating & ulasan dari UMKM untuk pekerja (1x per lamaran)
            $alreadyReviewed = $lockedApp->employer_rated_at !== null
                || TaskReview::query()
                    ->where('task_application_id', $lockedApp->id)
                    ->where('reviewer_role', 'employer')
                    ->exists();

            if (! $alreadyReviewed) {
                $commentText = trim((string) ($validated['review_comment'] ?? $validated['review_notes'] ?? ''));

                TaskReview::query()->create([
                    'task_application_id' => $lockedApp->id,
                    'task_id' => $task->id,
                    'reviewer_id' => $request->user()->id,
                    'reviewee_id' => $lockedApp->worker_id,
                    'reviewer_role' => 'employer',
                    'rating' => (int) $validated['rating'],
                    'comment' => $commentText !== '' ? $commentText : null,
                ]);

                $lockedApp->update([
                    'employer_rated_at' => now(),
                ]);

                RatingService::recalculateForUser((int) $lockedApp->worker_id, 'employer');
            }

            // Catatan atau apresiasi opsional jika diisi
            if ($request->filled('review_notes') && Schema::hasColumn('task_applications', 'review_notes')) {
                $lockedApp->update([
                    'review_notes' => $request->string('review_notes')->trim(),
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                ]);
            }

            // Tugas induk hanya berubah menjadi completed jika seluruh slot kuota sudah terisi dan diverifikasi UMKM
            $quota = max(1, (int) $task->worker_quota);
            $verifiedStatuses = [
                TaskPaymentStatus::PendingAdminValidation->value,
                TaskPaymentStatus::ValidatedByAdmin->value,
                ...TaskPaymentStatus::settledValues(),
            ];
            $verifiedCount = TaskPayment::query()
                ->whereIn('status', $verifiedStatuses)
                ->whereHas('application', function ($q) use ($task): void {
                    $q->where('task_id', $task->id)
                        ->where('status', 'accepted');
                })
                ->count();

            if ($verifiedCount >= $quota) {
                Task::query()
                    ->where('id', $task->id)
                    ->update(['status' => 'completed']);
            }
        }, 3);

        $employer = $request->user();
        $totalAmount = $savedPayment instanceof TaskPayment
            ? (int) $savedPayment->total_paid_by_employer
            : ((int) ($task->wage_amount ?? 0) + TaskPaymentStatus::calculateAdminFee((int) ($task->wage_amount ?? 0)));
        $formattedTotal = 'Rp '.number_format($totalAmount, 0, ',', '.');
        $code = $savedPayment instanceof TaskPayment ? sprintf('#KN-%05d', $savedPayment->id) : '#KN-PAY';

        ActivityLog::record(
            category: 'ledger',
            title: 'Bukti transfer UMKM diunggah',
            description: "{$employer->name} mengunggah bukti transfer {$formattedTotal} ({$code}) untuk tugas \"{$task->title}\"",
            actor: $employer,
            subject: $savedPayment ?? $application,
            isSensitive: true,
            metadata: [
                'kode_transaksi' => $code,
                'tugas' => $task->title,
                'total_transfer' => $formattedTotal,
                'status_sesudah' => TaskPaymentStatus::PendingAdminValidation->value,
            ],
            ipAddress: $request->ip(),
        );

        PlatformNotification::sendToAdmins(
            type: 'ledger',
            title: 'Bukti transfer pembayaran baru',
            message: "{$business->name} mengunggah bukti transfer {$formattedTotal} ({$code}) untuk validasi Admin.",
            url: '/admin/payments',
        );

        return back()->with('success', 'Hasil pekerjaan disetujui dan bukti transfer berhasil dikirim untuk validasi Admin.');
    }

    /**
     * Mengirimkan catatan atau saran perbaikan hasil kerja ke pekerja.
     */
    public function giveFeedback(
        Request $request,
        Task $task,
        TaskApplication $application
    ): RedirectResponse {
        $business = $request->user()->business;

        abort_if(
            $business === null,
            403,
            'Profil usaha belum tersedia.'
        );

        abort_unless(
            (int) $task->business_id === (int) $business->id,
            403
        );

        abort_unless(
            (int) $application->task_id === (int) $task->id,
            404
        );

        $validated = $request->validate([
            'notes' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'notes.required' => 'Saran atau catatan wajib diisi.',
            'notes.min' => 'Saran perbaikan minimal 5 karakter.',
            'notes.max' => 'Saran perbaikan maksimal 1000 karakter.',
        ]);

        if (Schema::hasColumn('task_applications', 'review_notes')) {
            $application->update([
                'review_notes' => $validated['notes'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        }

        return back()->with('success', 'Saran perbaikan berhasil dikirimkan kepada pekerja.');
    }

    /**
     * Mendukung status string maupun enum cast Laravel.
     */
    private function statusValue(mixed $status): string
    {
        return $status instanceof BackedEnum
            ? (string) $status->value
            : (string) $status;
    }
}
