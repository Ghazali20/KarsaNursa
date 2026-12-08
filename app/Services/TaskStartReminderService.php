<?php

namespace App\Services;

use App\Enums\TaskPaymentStatus;
use App\Models\TaskApplication;
use App\Models\User;
use App\Notifications\TaskStartReminderNotification;
use Throwable;

class TaskStartReminderService
{
    /**
     * Kirim pengingat hari-H (in-app + email) secara idempoten tanpa duplikasi
     * untuk tugas yang jadwal pelaksanaannya (starts_at) jatuh pada hari ini.
     */
    public static function sendDueReminders(?User $worker = null): int
    {
        $query = TaskApplication::query()
            ->where('status', 'accepted')
            ->whereNull('start_reminder_sent_at')
            ->whereHas('task', function ($taskQuery): void {
                $taskQuery->whereDate('starts_at', today());
            })
            ->whereDoesntHave('payment', function ($paymentQuery): void {
                $paymentQuery->whereIn('status', TaskPaymentStatus::settledValues());
            })
            ->with(['task.business', 'worker']);

        if ($worker instanceof User) {
            $query->where('worker_id', $worker->id);
        }

        $applications = $query->get();
        $sentCount = 0;

        foreach ($applications as $application) {
            $claimed = TaskApplication::query()
                ->where('id', $application->id)
                ->whereNull('start_reminder_sent_at')
                ->update(['start_reminder_sent_at' => now()]);

            if ($claimed !== 1) {
                continue;
            }

            $targetWorker = $application->worker;
            if (! $targetWorker instanceof User) {
                continue;
            }

            $startsAtFormatted = $application->task->starts_at?->format('d/m/Y H:i') ?? '-';
            $businessName = $application->task->business->name ?? 'UMKM Mitra';

            try {
                $targetWorker->notify(new TaskStartReminderNotification(
                    taskId: (int) $application->task_id,
                    applicationId: (int) $application->id,
                    taskTitle: (string) $application->task->title,
                    businessName: (string) $businessName,
                    startsAtFormatted: $startsAtFormatted,
                ));
                $sentCount++;
            } catch (Throwable) {
                // Tetap jaga alur utama aplikasi jika mail transport bermasalah.
            }
        }

        return $sentCount;
    }
}
