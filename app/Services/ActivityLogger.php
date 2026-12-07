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

        return ActivityLog::create([
            'user_id' => $actor->id,
            'user_name_snapshot' => $actor->name,
            'user_role_snapshot' => $actor->role,

            'action' => $action,

            'subject_type' => $subject !== null
                ? class_basename($subject)
                : null,

            'subject_id' => $subject?->getKey(),
            'subject_name_snapshot' => $subjectName,

            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,

            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
