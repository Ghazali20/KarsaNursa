<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TaskPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\TaskPayment;
use App\Notifications\PlatformNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PaymentValidationController extends Controller
{
    public function index(): Response
    {
        $payments = TaskPayment::query()
            ->with([
                'application.task.business.user:id,name',
                'application.worker.workerProfile:id,user_id,bank_name,account_number,account_holder_name',
                'validator:id,name',
            ])
            ->latest('id')
            ->get();

        $pendingValidationCount = $payments
            ->where('status', TaskPaymentStatus::PendingAdminValidation->value)
            ->count();

        $readyToDisburseCount = $payments
            ->where('status', TaskPaymentStatus::ValidatedByAdmin->value)
            ->count();

        $disbursedCount = $payments
            ->filter(fn (TaskPayment $payment): bool => in_array($payment->status, TaskPaymentStatus::settledValues(), true))
            ->count();

        $totalAdminFeeRevenue = (int) $payments
            ->filter(fn (TaskPayment $payment): bool => in_array(
                $payment->status,
                [
                    TaskPaymentStatus::ValidatedByAdmin->value,
                    TaskPaymentStatus::Disbursed->value,
                    TaskPaymentStatus::Paid->value,
                ],
                true
            ))
            ->sum(function (TaskPayment $payment): int {
                return $payment->admin_fee > 0
                    ? (int) $payment->admin_fee
                    : TaskPaymentStatus::calculateAdminFee((int) $payment->amount);
            });

        $items = $payments->map(function (TaskPayment $payment): array {
            $application = $payment->application;
            $task = $application?->task;
            $business = $task?->business;
            $worker = $application?->worker;
            $profile = $worker?->workerProfile;

            $amount = (int) $payment->amount;
            $adminFee = $payment->admin_fee > 0
                ? (int) $payment->admin_fee
                : TaskPaymentStatus::calculateAdminFee($amount);
            $totalPaid = $payment->total_paid_by_employer > 0
                ? (int) $payment->total_paid_by_employer
                : $amount + $adminFee;

            $statusEnum = TaskPaymentStatus::tryFrom($payment->status);

            return [
                'id' => $payment->id,
                'code' => sprintf('#KN-%05d', $payment->id),
                'taskTitle' => $task->title ?? 'Tugas UMKM',
                'businessName' => $business->name ?? 'UMKM Mitra',
                'employerName' => $business?->user->name ?? 'Pemilik UMKM',
                'workerName' => $worker->name ?? 'Pekerja',
                'workerEmail' => $worker->email ?? '-',
                'bankName' => $profile?->bank_name,
                'accountNumber' => $profile?->account_number,
                'accountHolderName' => $profile?->account_holder_name,
                'baseWage' => (int) ($payment->base_wage > 0 ? $payment->base_wage : $amount),
                'lateMinutes' => (int) $payment->late_minutes,
                'latePenaltyPercent' => (int) $payment->late_penalty_percent,
                'latePenaltyAmount' => (int) $payment->late_penalty_amount,
                'amount' => $amount,
                'adminFee' => $adminFee,
                'totalPaidByEmployer' => $totalPaid,
                'status' => $payment->status,
                'statusLabel' => $statusEnum?->label() ?? $payment->status,
                'employerTransferProofUrl' => $payment->employer_transfer_proof_path
                    ? Storage::url($payment->employer_transfer_proof_path)
                    : null,
                'adminDisbursementProofUrl' => $payment->admin_disbursement_proof_path
                    ? Storage::url($payment->admin_disbursement_proof_path)
                    : null,
                'validationNote' => $payment->validation_note,
                'adminValidatedAt' => $payment->admin_validated_at?->format('d M Y, H:i'),
                'disbursedAt' => $payment->disbursed_at?->format('d M Y, H:i'),
                'createdAt' => $payment->created_at?->format('d M Y, H:i') ?? '-',
            ];
        })->values()->all();

        return Inertia::render('admin/payments/index', [
            'stats' => [
                'pendingValidationCount' => $pendingValidationCount,
                'readyToDisburseCount' => $readyToDisburseCount,
                'disbursedCount' => $disbursedCount,
                'totalAdminFeeRevenue' => $totalAdminFeeRevenue,
            ],
            'payments' => $items,
        ]);
    }

    public function validateTransfer(Request $request, TaskPayment $payment): RedirectResponse
    {
        $admin = $request->user();

        if ($payment->status !== TaskPaymentStatus::PendingAdminValidation->value) {
            throw ValidationException::withMessages([
                'payment' => 'Hanya pembayaran berstatus Menunggu Validasi Admin yang dapat divalidasi.',
            ]);
        }

        $payment->update([
            'status' => TaskPaymentStatus::ValidatedByAdmin->value,
            'admin_validated_at' => now(),
            'validated_by' => $admin?->id,
            'validation_note' => null,
        ]);

        $payment->loadMissing('application.task.business.user');
        $taskTitle = $payment->application?->task->title ?? 'Tugas UMKM';
        $employerUser = $payment->application?->task->business->user;
        $code = sprintf('#KN-%05d', $payment->id);

        ActivityLog::record(
            category: 'ledger',
            title: 'Dana masuk divalidasi Admin',
            description: ($admin->name ?? 'Admin')." memvalidasi dana masuk {$code} untuk tugas \"{$taskTitle}\"",
            actor: $admin,
            subject: $payment,
            isSensitive: true,
            metadata: [
                'kode_transaksi' => $code,
                'status_sesudah' => TaskPaymentStatus::ValidatedByAdmin->value,
            ],
            ipAddress: $request->ip(),
        );

        PlatformNotification::sendToUser(
            user: $employerUser,
            type: 'ledger',
            title: 'Dana transfer divalidasi Admin',
            message: "Bukti transfer {$code} untuk tugas \"{$taskTitle}\" telah divalidasi Admin dan siap diteruskan ke pekerja.",
            url: '/employer/payments',
        );

        return back()->with('success', 'Dana masuk berhasil divalidasi. Silakan lanjutkan pencairan ke rekening pekerja.');
    }

    public function rejectTransfer(Request $request, TaskPayment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'validation_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'validation_note.required' => 'Alasan penolakan bukti transfer wajib diisi.',
            'validation_note.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        if ($payment->status !== TaskPaymentStatus::PendingAdminValidation->value) {
            throw ValidationException::withMessages([
                'payment' => 'Hanya pembayaran berstatus Menunggu Validasi Admin yang dapat ditolak.',
            ]);
        }

        $admin = $request->user();

        $payment->update([
            'status' => TaskPaymentStatus::Rejected->value,
            'validation_note' => $validated['validation_note'],
            'validated_by' => $admin?->id,
        ]);

        $payment->loadMissing('application.task.business.user');
        $taskTitle = $payment->application?->task->title ?? 'Tugas UMKM';
        $employerUser = $payment->application?->task->business->user;
        $code = sprintf('#KN-%05d', $payment->id);

        ActivityLog::record(
            category: 'ledger',
            title: 'Bukti transfer ditolak Admin',
            description: ($admin->name ?? 'Admin')." menolak bukti transfer {$code} untuk tugas \"{$taskTitle}\"",
            actor: $admin,
            subject: $payment,
            isSensitive: true,
            metadata: [
                'kode_transaksi' => $code,
                'status_sesudah' => TaskPaymentStatus::Rejected->value,
                'alasan' => $validated['validation_note'],
            ],
            ipAddress: $request->ip(),
        );

        PlatformNotification::sendToUser(
            user: $employerUser,
            type: 'ledger',
            title: 'Bukti transfer perlu diunggah ulang',
            message: "Bukti transfer {$code} ditolak Admin: {$validated['validation_note']}",
            url: '/employer/payments',
        );

        return back()->with('success', 'Bukti transfer ditolak. UMKM telah diberitahu untuk mengunggah ulang.');
    }

    public function disburse(Request $request, TaskPayment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'disbursement_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'disbursement_proof.required' => 'Bukti transfer pencairan ke Worker wajib diunggah.',
            'disbursement_proof.mimes' => 'Format bukti harus JPG, PNG, atau PDF.',
            'disbursement_proof.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        if ($payment->status !== TaskPaymentStatus::ValidatedByAdmin->value) {
            throw ValidationException::withMessages([
                'payment' => 'Dana harus divalidasi Admin terlebih dahulu sebelum diteruskan ke pekerja.',
            ]);
        }

        $admin = $request->user();
        $storedPath = $validated['disbursement_proof']->store('payment-proofs/admin', 'public');
        $proofPath = is_string($storedPath) ? $storedPath : null;

        DB::transaction(function () use ($payment, $proofPath): void {
            $locked = TaskPayment::query()
                ->with('application.task')
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $now = now();
            $locked->update([
                'status' => TaskPaymentStatus::Disbursed->value,
                'admin_disbursement_proof_path' => $proofPath,
                'disbursed_at' => $now,
                'paid_at' => $now,
            ]);

            if ($locked->application !== null) {
                $locked->application->update([
                    'status' => 'completed',
                ]);
            }

            $task = $locked->application?->task;
            if ($task !== null) {
                $quota = max(1, (int) $task->worker_quota);

                $totalSettled = TaskPayment::query()
                    ->whereIn('status', TaskPaymentStatus::settledValues())
                    ->whereHas('application', function ($q) use ($task): void {
                        $q->where('task_id', $task->id)
                            ->whereIn('status', ['accepted', 'completed']);
                    })
                    ->count();

                if ($totalSettled >= $quota) {
                    Task::query()
                        ->where('id', $task->id)
                        ->update(['status' => 'completed']);
                }
            }
        }, 3);

        $payment->loadMissing('application.task.business.user', 'application.worker');
        $taskTitle = $payment->application?->task->title ?? 'Tugas UMKM';
        $employerUser = $payment->application?->task->business->user;
        $workerUser = $payment->application?->worker;
        $code = sprintf('#KN-%05d', $payment->id);
        $formattedWage = 'Rp '.number_format((int) $payment->amount, 0, ',', '.');

        ActivityLog::record(
            category: 'ledger',
            title: 'Dana diteruskan ke pekerja',
            description: ($admin->name ?? 'Admin')." meneruskan upah {$formattedWage} ({$code}) kepada ".($workerUser->name ?? 'Pekerja'),
            actor: $admin,
            subject: $payment,
            isSensitive: true,
            metadata: [
                'kode_transaksi' => $code,
                'nominal_upah' => $formattedWage,
                'status_sesudah' => TaskPaymentStatus::Disbursed->value,
            ],
            ipAddress: $request->ip(),
        );

        PlatformNotification::sendToUser(
            user: $workerUser,
            type: 'ledger',
            title: 'Upah telah diteruskan ke rekening Anda',
            message: "Dana upah {$formattedWage} untuk tugas \"{$taskTitle}\" ({$code}) telah diteruskan oleh Admin.",
            url: '/worker/earnings',
        );

        PlatformNotification::sendToUser(
            user: $employerUser,
            type: 'ledger',
            title: 'Upah pekerja telah dicairkan',
            message: "Admin telah meneruskan dana upah {$formattedWage} ({$code}) ke pekerja untuk tugas \"{$taskTitle}\".",
            url: '/employer/payments',
        );

        return back()->with('success', 'Dana berhasil diteruskan ke rekening pekerja dan status diperbarui menjadi Diteruskan ke Pekerja.');
    }
}
