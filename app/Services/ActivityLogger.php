<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * Menyimpan catatan aktivitas pengguna.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function log(
        User $actor,
        string $action,
        string $description,
        ?Model $subject = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): ActivityLog {
        $subjectName = null;

        if ($subject !== null) {
            $subjectName = $subject->getAttribute('name')
                ?? $subject->getAttribute('title')
                ?? class_basename($subject).' #'.$subject->getKey();
        }

        $category = match (true) {
            str_starts_with($action, 'task_') => 'moderation',
            str_starts_with($action, 'user_'), str_starts_with($action, 'verification_') => 'verification',
            str_starts_with($action, 'payment_'), str_starts_with($action, 'ledger_') => 'ledger',
            str_starts_with($action, 'dispute_') => 'dispute',
            default => 'system',
        };

        $title = match ($action) {
            'task_approved' => 'Tugas disetujui',
            'task_rejected' => 'Tugas ditolak',
            'task_suspended' => 'Tugas ditangguhkan',
            'task_created', 'task_submitted' => 'Tugas baru diajukan',
            default => ucfirst(str_replace('_', ' ', $action)),
        };

        $isSensitive = in_array($action, [
            'task_approved',
            'task_rejected',
            'task_suspended',
            'user_approved',
            'user_rejected',
        ], true);

        $metadata = array_filter([
            'action' => $action,
            'subject_name' => $subjectName,
            'status_sebelum' => $oldValues['status'] ?? null,
            'status_sesudah' => $newValues['status'] ?? null,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'user_agent' => request()->userAgent(),
        ], fn (mixed $value): bool => $value !== null);

        return ActivityLog::record(
            category: $category,
            title: $title,
            description: $description,
            actor: $actor,
            subject: $subject,
            isSensitive: $isSensitive,
            metadata: $metadata,
            ipAddress: request()->ip(),
        );
    }
}
