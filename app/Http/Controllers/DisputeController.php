<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\TaskApplication;
use App\Models\TaskDispute;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DisputeController extends Controller
{
    public function storeFromWorker(Request $request, TaskApplication $application): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User || $application->worker_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk melaporkan tugas ini.');
        }

        $application->loadMissing('task.business');

        return $this->storeDispute(
            request: $request,
            application: $application,
            reporter: $user,
            reportedUserId: $application->task->business->user_id,
            initialStatus: 'waiting_employer',
        );
    }

    public function storeFromEmployer(Request $request, TaskApplication $application): RedirectResponse
    {
        $user = $request->user();
        $application->loadMissing('task.business');

        if (! $user instanceof User || $application->task->business->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk melaporkan lamaran ini.');
        }

        return $this->storeDispute(
            request: $request,
            application: $application,
            reporter: $user,
            reportedUserId: $application->worker_id,
            initialStatus: 'waiting_worker',
        );
    }

    private function storeDispute(
        Request $request,
        TaskApplication $application,
        User $reporter,
        int $reportedUserId,
        string $initialStatus,
    ): RedirectResponse {
        if ($application->status !== 'accepted') {
            return back()->with('error', 'Sengketa hanya dapat diajukan untuk tugas yang sudah diterima.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:15', 'max:1000'],
            'priority' => ['nullable', 'in:low,medium,high'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'title.required' => 'Kategori masalah wajib dipilih.',
            'description.required' => 'Kronologi masalah wajib diisi.',
            'description.min' => 'Kronologi masalah minimal 15 karakter.',
            'evidence.mimes' => 'Bukti pendukung harus berupa file JPG, PNG, atau PDF.',
            'evidence.max' => 'Ukuran file bukti maksimal 5 MB.',
        ]);

        $evidencePath = null;
        if ($request->hasFile('evidence')) {
            $stored = $request->file('evidence')->store('dispute-evidences', 'public');
            $evidencePath = is_string($stored) ? $stored : null;
        }

        $dispute = TaskDispute::query()->create([
            'task_id' => $application->task_id,
            'task_application_id' => $application->id,
            'reporter_id' => $reporter->id,
            'reported_user_id' => $reportedUserId,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'evidence_path' => $evidencePath,
            'priority' => $validated['priority'] ?? 'medium',
            'status' => $initialStatus,
        ]);

        $disputeCode = $dispute->dispute_code ?? '#KN-D'.str_pad((string) $dispute->id, 4, '0', STR_PAD_LEFT);
        ActivityLog::record(
            category: 'dispute',
            title: 'Sengketa baru diajukan',
            description: "{$reporter->name} mengajukan sengketa {$disputeCode} ({$validated['title']}) pada tugas \"{$application->task->title}\"",
            actor: $reporter,
            subject: $dispute,
            isSensitive: true,
            metadata: [
                'kode_sengketa' => $disputeCode,
                'prioritas' => $dispute->priority,
                'status' => $initialStatus,
            ],
            ipAddress: $request->ip(),
        );

        PlatformNotification::sendToAdmins(
            type: 'dispute',
            title: 'Laporan sengketa baru',
            message: "{$reporter->name} melaporkan sengketa {$disputeCode} ({$validated['title']}) pada tugas \"{$application->task->title}\".",
            url: '/admin/reports',
        );

        if ($initialStatus === 'waiting_employer') {
            PlatformNotification::sendToUser(
                user: $application->task->business->user,
                type: 'dispute',
                title: 'Sengketa baru dari Pekerja',
                message: "{$reporter->name} mengajukan laporan {$disputeCode} ({$validated['title']}) pada tugas \"{$application->task->title}\".",
                url: '/employer/applications',
            );
        }

        return back()->with('success', 'Laporan sengketa berhasil dikirim dan akan segera ditinjau Admin.');
    }
}
