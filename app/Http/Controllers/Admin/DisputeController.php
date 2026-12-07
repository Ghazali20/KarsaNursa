<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TaskDispute;
use App\Notifications\PlatformNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DisputeController extends Controller
{
    public function index(Request $request): Response
    {
        $now = Carbon::now();

        $allDisputes = TaskDispute::query()
            ->with([
                'task:id,business_id,title,wage_amount',
                'task.business:id,user_id,name',
                'reporter:id,name,role',
                'reportedUser:id,name,role',
            ])
            ->latest('id')
            ->get();

        $openDisputes = $allDisputes->filter(
            fn (TaskDispute $dispute): bool => $dispute->status !== 'resolved'
        );

        $openCount = $openDisputes->count();
        $highPriorityCount = $openDisputes->filter(
            fn (TaskDispute $dispute): bool => $dispute->priority === 'high'
        )->count();
        $mediationCount = $allDisputes->filter(
            fn (TaskDispute $dispute): bool => $dispute->status === 'mediation'
        )->count();

        $resolvedDisputes = $allDisputes->filter(
            fn (TaskDispute $dispute): bool => $dispute->status === 'resolved'
        );

        $slaHoursList = $resolvedDisputes
            ->map(function (TaskDispute $dispute): ?float {
                if ($dispute->created_at === null || $dispute->resolved_at === null) {
                    return null;
                }

                return max(1.0, (float) $dispute->created_at->diffInHours($dispute->resolved_at));
            })
            ->filter(fn (?float $hours): bool => $hours !== null);

        $avgSlaHours = $slaHoursList->isNotEmpty()
            ? (int) max(1, round($slaHoursList->avg() ?? 0))
            : 0;

        $resolvedThisMonthCount = $resolvedDisputes->filter(function (TaskDispute $dispute) use ($now): bool {
            $resolvedAt = $dispute->resolved_at ?? $dispute->updated_at;

            return $resolvedAt !== null
                && $resolvedAt->year === $now->year
                && $resolvedAt->month === $now->month;
        })->count();

        $totalCount = $allDisputes->count();
        $agreementRate = $totalCount > 0
            ? (int) round(($resolvedDisputes->count() / $totalCount) * 100)
            : 0;

        $disputes = $allDisputes->map(function (TaskDispute $dispute): array {
            $employerName = $dispute->task->business->name;
            $workerName = $dispute->reporter->role === 'worker'
                ? $dispute->reporter->name
                : $dispute->reportedUser->name;

            $statusLabel = match ($dispute->status) {
                'waiting_employer' => 'Menunggu UMKM',
                'waiting_worker' => 'Menunggu Pekerja',
                'mediation' => 'Mediasi',
                'resolved' => 'Selesai',
                default => 'Menunggu UMKM',
            };

            return [
                'id' => $dispute->id,
                'disputeCode' => $dispute->dispute_code ?? '#KN-D'.str_pad((string) $dispute->id, 4, '0', STR_PAD_LEFT),
                'title' => $dispute->title,
                'description' => $dispute->description,
                'priority' => $dispute->priority,
                'status' => $dispute->status,
                'statusLabel' => $statusLabel,
                'employerName' => $employerName,
                'workerName' => $workerName,
                'reporterName' => $dispute->reporter->name,
                'reporterRole' => $dispute->reporter->role === 'employer' ? 'UMKM' : 'Pekerja',
                'taskTitle' => $dispute->task->title,
                'wageAmount' => (int) ($dispute->task->wage_amount ?? 0),
                'evidenceUrl' => $dispute->evidence_path ? Storage::url($dispute->evidence_path) : null,
                'resolutionNote' => $dispute->resolution_note,
                'createdAt' => $dispute->created_at?->format('d M Y, H:i') ?? '-',
                'resolvedAt' => $dispute->resolved_at?->format('d M Y, H:i'),
            ];
        })->values()->all();

        return Inertia::render('admin/reports/index', [
            'stats' => [
                'openCount' => $openCount,
                'highPriorityCount' => $highPriorityCount,
                'mediationCount' => $mediationCount,
                'avgSlaHours' => $avgSlaHours,
                'resolvedThisMonthCount' => $resolvedThisMonthCount,
                'agreementRate' => $agreementRate,
            ],
            'disputes' => $disputes,
        ]);
    }

    public function mediate(Request $request, TaskDispute $dispute): RedirectResponse
    {
        if ($dispute->status !== 'resolved') {
            $previousStatus = $dispute->status;
            $dispute->update([
                'status' => 'mediation',
            ]);

            $admin = $request->user();
            $disputeCode = $dispute->dispute_code ?? '#KN-D'.str_pad((string) $dispute->id, 4, '0', STR_PAD_LEFT);
            ActivityLog::record(
                category: 'dispute',
                title: 'Sengketa masuk mediasi',
                description: ($admin->name ?? 'Admin')." memindahkan sengketa {$disputeCode} ke tahap mediasi",
                actor: $admin,
                subject: $dispute,
                isSensitive: true,
                metadata: [
                    'kode_sengketa' => $disputeCode,
                    'status_sebelum' => $previousStatus,
                    'status_sesudah' => 'mediation',
                ],
                ipAddress: $request->ip(),
            );

            $dispute->loadMissing(['task.business.user', 'reporter:id,role', 'reportedUser:id,role']);
            $employerUser = $dispute->task->business->user;
            $workerUser = $dispute->reporter->role === 'worker' ? $dispute->reporter : $dispute->reportedUser;

            PlatformNotification::sendToUser(
                user: $employerUser,
                type: 'dispute',
                title: 'Sengketa dalam mediasi',
                message: "Laporan {$disputeCode} sedang ditangani Admin pada tahap mediasi.",
                url: '/employer/applications',
            );

            PlatformNotification::sendToUser(
                user: $workerUser,
                type: 'dispute',
                title: 'Sengketa dalam mediasi',
                message: "Laporan {$disputeCode} sedang ditangani Admin pada tahap mediasi.",
                url: '/worker/applications',
            );
        }

        return back()->with('success', 'Status sengketa diperbarui menjadi Dalam Mediasi.');
    }

    public function resolve(Request $request, TaskDispute $dispute): RedirectResponse
    {
        $validated = $request->validate([
            'resolution_note' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'resolution_note.required' => 'Catatan keputusan admin wajib diisi.',
            'resolution_note.min' => 'Catatan keputusan minimal 10 karakter.',
        ]);

        $previousStatus = $dispute->status;
        $admin = $request->user();

        $dispute->update([
            'status' => 'resolved',
            'resolution_note' => $validated['resolution_note'],
            'resolved_by' => $admin?->id,
            'resolved_at' => now(),
        ]);

        $disputeCode = $dispute->dispute_code ?? '#KN-D'.str_pad((string) $dispute->id, 4, '0', STR_PAD_LEFT);
        ActivityLog::record(
            category: 'dispute',
            title: 'Sengketa diselesaikan',
            description: ($admin->name ?? 'Admin')." menyelesaikan sengketa {$disputeCode}",
            actor: $admin,
            subject: $dispute,
            isSensitive: true,
            metadata: [
                'kode_sengketa' => $disputeCode,
                'status_sebelum' => $previousStatus,
                'status_sesudah' => 'resolved',
                'catatan_keputusan' => $validated['resolution_note'],
            ],
            ipAddress: $request->ip(),
        );

        $dispute->loadMissing(['task.business.user', 'reporter:id,role', 'reportedUser:id,role']);
        $employerUser = $dispute->task->business->user;
        $workerUser = $dispute->reporter->role === 'worker' ? $dispute->reporter : $dispute->reportedUser;

        PlatformNotification::sendToUser(
            user: $employerUser,
            type: 'dispute',
            title: 'Sengketa diselesaikan Admin',
            message: "Sengketa {$disputeCode} telah diselesaikan: {$validated['resolution_note']}",
            url: '/employer/applications',
        );

        PlatformNotification::sendToUser(
            user: $workerUser,
            type: 'dispute',
            title: 'Sengketa diselesaikan Admin',
            message: "Sengketa {$disputeCode} telah diselesaikan: {$validated['resolution_note']}",
            url: '/worker/applications',
        );

        return back()->with('success', 'Sengketa berhasil diselesaikan.');
    }
}
