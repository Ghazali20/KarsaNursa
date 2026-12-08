<?php

namespace App\Http\Controllers\Employer;

use App\Enums\TaskPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\TaskApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationInboxController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Carbon::setLocale('id');

        $business = $request->user()->business;

        abort_if(
            $business === null,
            403,
            'Profil usaha belum tersedia.'
        );

        $applications = TaskApplication::query()
            ->whereHas('task', function ($query) use ($business) {
                $query->where('business_id', $business->id);
            })
            ->with([
                'worker:id,name,email,phone,verification_status',
                'worker.workerProfile',
                'task:id,business_id,title,status,worker_quota,wage_amount,starts_at,ends_at,location_address',
                'payment',
            ])
            ->latest('created_at')
            ->get();

        $workerIds = $applications->pluck('worker_id')->unique()->filter();

        // Hitung riwayat tugas selesai pekerja di platform (status paid atau disbursed)
        $completedCounts = TaskApplication::query()
            ->whereIn('worker_id', $workerIds)
            ->whereIn('status', ['accepted', 'completed'])
            ->whereHas('payment', fn ($q) => $q->whereIn('status', TaskPaymentStatus::settledValues()))
            ->groupBy('worker_id')
            ->selectRaw('worker_id, count(*) as count')
            ->pluck('count', 'worker_id');

        $acceptedByTask = $applications
            ->where('status', 'accepted')
            ->groupBy('task_id')
            ->map(fn ($items) => $items->count());

        $stats = [
            'total' => $applications->count(),
            'pending' => $applications
                ->where('status', 'pending')
                ->count(),
            'accepted' => $applications
                ->where('status', 'accepted')
                ->count(),
            'rejected' => $applications
                ->where('status', 'rejected')
                ->count(),
            'pendingPayments' => $applications
                ->filter(
                    fn (TaskApplication $application): bool => $application
                        ->payment?->status
                        === TaskPaymentStatus::Pending->value
                )
                ->count(),
        ];

        $applicationList = $applications
            ->map(function (TaskApplication $application) use ($acceptedByTask, $completedCounts): array {
                $worker = $application->worker;
                $profile = $worker->workerProfile;
                $ratingCount = (int) ($profile->rating_count ?? 0);
                $ratingAvg = (float) ($profile->rating_avg ?? 0);

                return [
                    'id' => $application->id,
                    'taskId' => $application->task->id,
                    'taskTitle' => $application->task->title,
                    'taskStatus' => $application->task->status,
                    'taskQuota' => (int) $application->task->worker_quota,
                    'taskAcceptedCount' => (int) ($acceptedByTask[$application->task_id] ?? 0),
                    'workerId' => $worker->id,
                    'workerName' => $worker->name,
                    'workerEmail' => $worker->email,
                    'workerPhone' => $worker->phone ?? '-',
                    'isVerified' => $worker->verification_status === 'approved',
                    'rating' => $ratingCount > 0 ? number_format($ratingAvg, 1) : '0.0',
                    'ratingCount' => $ratingCount,
                    'completedTasks' => (int) ($completedCounts[$application->worker_id] ?? 0),
                    'skills' => is_array($profile?->skills) && count($profile->skills) > 0
                        ? $profile->skills
                        : ['Ketelitian', 'Operasional', 'Kerja Tim'],
                    'status' => $application->status,
                    'appliedAt' => $application->created_at
                        ?->format('d/m/Y H:i'),
                    'applicantNote' => $application->applicant_note ?? $application->message ?? null,
                    'qualificationDocumentUrl' => $application->qualification_document_path
                        ? Storage::url($application->qualification_document_path)
                        : null,
                    'reviewedAt' => $application->reviewed_at
                        ?->format('d/m/Y H:i'),
                    'reviewNotes' => $application->review_notes,
                    'wageAmount' => $application->payment->amount
                        ?? (int) $application->task->wage_amount,
                    'paymentStatus' => $application->payment?->status,
                    'paymentStatusLabel' => $application->payment === null
                        ? null
                        : TaskPaymentStatus::tryFrom(
                            $application->payment->status
                        )?->label(),
                    'paidAt' => $application->payment?->paid_at
                        ?->format('d/m/Y H:i'),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('employer/applications/index', [
            'stats' => $stats,
            'applications' => $applicationList,
        ]);
    }
}
