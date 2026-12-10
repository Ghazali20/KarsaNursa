<?php

namespace App\Http\Controllers\Worker;

use App\Enums\TaskApplicationStatus;
use App\Enums\TaskPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Models\TaskPayment;
use App\Services\TaskStartReminderService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $worker = $request->user();

        if ($worker !== null) {
            TaskStartReminderService::sendDueReminders($worker);
        }

        $tasksCollection = Task::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('application_deadline', '>', now())
            ->whereHas('business.user', function ($query) {
                $query->where(
                    'verification_status',
                    'approved'
                );
            })
            ->withCount([
                'applications as accepted_count' => function ($query): void {
                    $query->where('status', TaskApplicationStatus::Accepted->value);
                },
            ])
            ->with('business')
            ->latest('published_at')
            ->get();

        $applicationsByTaskId = TaskApplication::query()
            ->where('worker_id', $worker->id)
            ->whereIn('task_id', $tasksCollection->pluck('id'))
            ->get()
            ->keyBy('task_id');

        $recommendedTasks = $tasksCollection
            ->map(function (Task $task) use ($applicationsByTaskId): array {
                $application = $applicationsByTaskId->get($task->id);
                $applicationStatus = $application?->status;
                $quota = (int) ($task->worker_quota ?? 0);
                $accepted = (int) ($task->accepted_count ?? 0);
                $remaining = max(0, $quota - $accepted);

                return [
                    'id' => $task->id,
                    'title' => $task->title,
                    'category' => $task->category,
                    'businessName' => $task->business->name,
                    'locationAddress' => $task->location_address,
                    'wageAmount' => $task->wage_amount === null
                        ? null
                        : (int) $task->wage_amount,
                    'workerQuota' => $quota,
                    'acceptedCount' => $accepted,
                    'remainingQuota' => $remaining,
                    'isFull' => $quota > 0 && $remaining === 0,
                    'startsAt' => $task->starts_at?->format('d/m/Y H:i'),
                    'endsAt' => $task->ends_at?->format('d/m/Y H:i'),
                    'applicationStatus' => $applicationStatus,
                ];
            })
            ->values()
            ->all();

        $pendingApplications = TaskApplication::query()
            ->where('worker_id', $worker->id)
            ->where('status', TaskApplicationStatus::Pending->value)
            ->count();

        $pendingStatuses = [
            TaskPaymentStatus::Pending->value,
            TaskPaymentStatus::PendingEmployerTransfer->value,
            TaskPaymentStatus::PendingAdminValidation->value,
            TaskPaymentStatus::ValidatedByAdmin->value,
        ];

        $activeAssignments = TaskApplication::query()
            ->where('worker_id', $worker->id)
            ->where('status', TaskApplicationStatus::Accepted->value)
            ->whereHas('payment', function ($query) use ($pendingStatuses): void {
                $query->whereIn('status', $pendingStatuses);
            })
            ->count();

        $pendingWages = TaskPayment::query()
            ->whereIn('status', $pendingStatuses)
            ->whereHas(
                'application',
                function ($query) use ($worker) {
                    $query->where('worker_id', $worker->id);
                }
            )
            ->sum('amount');

        $monthlyWages = TaskPayment::query()
            ->whereIn('status', TaskPaymentStatus::settledValues())
            ->whereBetween('paid_at', [
                now()->startOfMonth(),
                now()->endOfMonth(),
            ])
            ->whereHas(
                'application',
                function ($query) use ($worker) {
                    $query->where('worker_id', $worker->id);
                }
            )
            ->sum('amount');

        $worker->loadMissing('workerProfile');
        $ratingScore = (float) ($worker->workerProfile->rating_avg ?? 0);
        $ratingCount = (int) ($worker->workerProfile->rating_count ?? 0);

        return Inertia::render('worker/dashboard', [
            'recommendedTasks' => $recommendedTasks,
            'pendingApplications' => $pendingApplications,
            'activeAssignments' => $activeAssignments,
            'pendingWages' => (int) $pendingWages,
            'monthlyWages' => (int) $monthlyWages,
            'ratingScore' => $ratingScore,
            'ratingCount' => $ratingCount,
        ]);
    }
}
