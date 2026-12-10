<?php

namespace App\Http\Controllers\Worker;

use App\Enums\TaskPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\TaskApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class EarningsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $worker = $request->user();

        abort_unless(
            $worker !== null && $worker->role === 'worker',
            403
        );

        $worker->loadMissing('workerProfile');
        $workerProfile = $worker->workerProfile;

        $applications = TaskApplication::query()
            ->where('worker_id', $worker->id)
            ->whereIn('status', ['accepted', 'completed'])
            ->with([
                'task.business',
                'payment',
            ])
            ->latest('updated_at')
            ->get();

        $now = Carbon::now();

        $availableEarnings = $applications
            ->filter(fn (TaskApplication $app): bool => in_array($app->payment?->status, TaskPaymentStatus::settledValues(), true))
            ->sum(fn (TaskApplication $app): int => (int) ($app->payment->amount ?? $app->task->wage_amount ?? 0));

        $monthlyEarnings = $applications
            ->filter(function (TaskApplication $app) use ($now): bool {
                if (! in_array($app->payment?->status, TaskPaymentStatus::settledValues(), true)) {
                    return false;
                }
                $paidDate = $app->payment->disbursed_at ?? $app->payment->paid_at ?? $app->updated_at;

                return $paidDate !== null
                    && $paidDate->year === $now->year
                    && $paidDate->month === $now->month;
            })
            ->sum(fn (TaskApplication $app): int => (int) ($app->payment->amount ?? $app->task->wage_amount ?? 0));

        $totalMinutes = $applications
            ->filter(fn (TaskApplication $app): bool => in_array($app->payment?->status, TaskPaymentStatus::settledValues(), true))
            ->sum(function (TaskApplication $app): int {
                if ($app->checked_in_at !== null && $app->checked_out_at !== null) {
                    $minutes = $app->checked_in_at->diffInMinutes($app->checked_out_at);

                    return max(1, (int) $minutes);
                }

                return 240;
            });

        $completedCount = $applications
            ->filter(fn (TaskApplication $app): bool => in_array($app->payment?->status, TaskPaymentStatus::settledValues(), true))
            ->count();

        $items = $applications->map(function (TaskApplication $app) use ($workerProfile): array {
            $paymentStatus = $app->payment?->status;
            $isPaid = in_array($paymentStatus, TaskPaymentStatus::settledValues(), true);
            $isSubmitted = $app->proof_submitted_at !== null;

            $statusKey = $isPaid
                ? 'approved'
                : (in_array($paymentStatus, [
                    TaskPaymentStatus::PendingAdminValidation->value,
                    TaskPaymentStatus::ValidatedByAdmin->value,
                ], true) || $isSubmitted
                    ? 'processing'
                    : 'pending');

            $statusText = match ($paymentStatus) {
                TaskPaymentStatus::Paid->value, TaskPaymentStatus::Disbursed->value => 'Sudah Ditransfer',
                TaskPaymentStatus::ValidatedByAdmin->value => 'Divalidasi Admin',
                TaskPaymentStatus::PendingAdminValidation->value => 'Menunggu Validasi Admin',
                TaskPaymentStatus::Rejected->value => 'Bukti Transfer Ditolak',
                default => $isSubmitted ? 'Menunggu Transfer UMKM' : 'Berjalan',
            };

            $dateRef = $app->payment->paid_at
                ?? $app->proof_submitted_at
                ?? $app->updated_at;

            $hoursFormatted = '-';
            if ($app->checked_in_at !== null && $app->checked_out_at !== null) {
                $mins = max(1, (int) $app->checked_in_at->diffInMinutes($app->checked_out_at));
                $h = intdiv($mins, 60);
                $m = $mins % 60;
                $mFormatted = sprintf('%02d', $m);
                $hoursFormatted = $m > 0 ? "{$h}j {$mFormatted}m" : "{$h}j";
            } elseif ($isPaid) {
                $hoursFormatted = '4j';
            }

            return [
                'id' => $app->id,
                'taskTitle' => $app->task->title,
                'businessName' => $app->task->business->name ?? 'UMKM Mitra',
                'dateLabel' => $dateRef?->translatedFormat('d M Y') ?? '-',
                'hoursLabel' => $hoursFormatted,
                'baseWage' => (int) ($app->payment?->base_wage > 0 ? $app->payment->base_wage : ($app->task->wage_amount ?? 0)),
                'lateMinutes' => (int) ($app->payment->late_minutes ?? 0),
                'latePenaltyPercent' => (int) ($app->payment->late_penalty_percent ?? 0),
                'latePenaltyAmount' => (int) ($app->payment->late_penalty_amount ?? 0),
                'wageAmount' => (int) ($app->payment->amount ?? $app->task->wage_amount ?? 0),
                'adminDisbursementProofUrl' => $app->payment?->admin_disbursement_proof_path
                    ? Storage::url($app->payment->admin_disbursement_proof_path)
                    : null,
                'disbursedAt' => ($app->payment->disbursed_at ?? $app->payment?->paid_at)?->translatedFormat('d M Y, H:i'),
                'bankName' => $workerProfile->bank_name ?? 'BCA',
                'accountNumber' => $workerProfile?->account_number,
                'accountHolderName' => $workerProfile?->account_holder_name,
                'statusKey' => $statusKey,
                'statusLabel' => $statusText,
            ];
        })->values()->all();

        return Inertia::render('worker/earnings/index', [
            'periodLabel' => $now->translatedFormat('F Y'),
            'availableEarnings' => (int) $availableEarnings,
            'monthlyEarnings' => (int) $monthlyEarnings,
            'totalHours' => round($totalMinutes / 60, 1),
            'completedCount' => $completedCount,
            'items' => $items,
        ]);
    }
}
