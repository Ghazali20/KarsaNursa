<?php

namespace App\Http\Controllers\Worker;

use App\Enums\TaskPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\TaskApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class WorkHistoryController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $worker = $request->user();

        abort_unless(
            $worker !== null && $worker->role === 'worker',
            403
        );

        $worker->loadMissing('workerProfile');

        $applications = TaskApplication::query()
            ->where('worker_id', $worker->id)
            ->whereIn('status', ['accepted', 'completed'])
            ->with([
                'task.business',
                'payment',
                'reviews',
            ])
            ->latest('updated_at')
            ->get();

        $totalMinutes = $applications->sum(function (TaskApplication $app): int {
            if ($app->checked_in_at !== null && $app->checked_out_at !== null) {
                $minutes = $app->checked_in_at->diffInMinutes($app->checked_out_at);

                return max(60, (int) $minutes);
            }

            return in_array($app->payment?->status, TaskPaymentStatus::settledValues(), true) ? 240 : 0;
        });

        $completedCount = $applications
            ->filter(fn (TaskApplication $app): bool => in_array($app->payment?->status, TaskPaymentStatus::settledValues(), true))
            ->count();

        $joinedAt = $worker->created_at ?? Carbon::now();

        $reviewableStatuses = [
            TaskPaymentStatus::PendingAdminValidation->value,
            TaskPaymentStatus::ValidatedByAdmin->value,
            ...TaskPaymentStatus::settledValues(),
        ];

        $histories = $applications->values()->map(function (TaskApplication $app) use ($reviewableStatuses): array {
            $paymentStatus = $app->payment?->status;
            $isPaid = in_array($paymentStatus, TaskPaymentStatus::settledValues(), true);
            $isApprovedOrProcessed = in_array($paymentStatus, $reviewableStatuses, true);
            $isSubmitted = $app->proof_submitted_at !== null;

            $statusKey = $isPaid
                ? 'approved'
                : ($isSubmitted ? 'processing' : 'pending');

            $statusLabel = $isPaid
                ? 'Disetujui'
                : ($isSubmitted ? 'Diproses' : 'Berjalan');

            $dateRef = $app->payment->paid_at
                ?? $app->proof_submitted_at
                ?? $app->checked_out_at
                ?? $app->updated_at;

            $workerReview = $app->reviews->firstWhere('reviewer_role', 'worker');
            $hasReviewed = $workerReview !== null || $app->worker_rated_at !== null;

            return [
                'id' => $app->id,
                'taskTitle' => $app->task->title,
                'businessName' => $app->task->business->name ?? 'UMKM Mitra',
                'dateLabel' => $dateRef?->translatedFormat('d M Y') ?? '-',
                'wageAmount' => (int) ($app->payment->amount ?? $app->task->wage_amount ?? 0),
                'baseWage' => (int) ($app->payment?->base_wage > 0 ? $app->payment->base_wage : ($app->task->wage_amount ?? 0)),
                'lateMinutes' => (int) ($app->payment->late_minutes ?? 0),
                'latePenaltyPercent' => (int) ($app->payment->late_penalty_percent ?? 0),
                'latePenaltyAmount' => (int) ($app->payment->late_penalty_amount ?? 0),
                'statusKey' => $statusKey,
                'statusLabel' => $statusLabel,
                'rating' => $workerReview?->rating,
                'reviewComment' => $workerReview?->comment,
                'canReview' => $isApprovedOrProcessed && ! $hasReviewed,
            ];
        })->all();

        $ratingAvg = (float) ($worker->workerProfile->rating_avg ?? 0);
        $ratingCount = (int) ($worker->workerProfile->rating_count ?? 0);

        return Inertia::render('worker/history/index', [
            'profile' => [
                'name' => $worker->name,
                'completedTasksCount' => $completedCount,
                'totalHours' => round($totalMinutes / 60, 1),
                'joinedSince' => $joinedAt->translatedFormat('M Y'),
                'rating' => number_format($ratingAvg, 1, ',', '.'),
                'reviewCount' => $ratingCount,
            ],
            'histories' => $histories,
        ]);
    }
}
