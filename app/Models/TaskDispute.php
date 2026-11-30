<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $dispute_code
 * @property int $task_id
 * @property int|null $task_application_id
 * @property int $reporter_id
 * @property int $reported_user_id
 * @property string $title
 * @property string $description
 * @property string|null $evidence_path
 * @property string $priority
 * @property string $status
 * @property string|null $resolution_note
 * @property int|null $resolved_by
 * @property Carbon|null $resolved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'dispute_code',
    'task_id',
    'task_application_id',
    'reporter_id',
    'reported_user_id',
    'title',
    'description',
    'evidence_path',
    'priority',
    'status',
    'resolution_note',
    'resolved_by',
    'resolved_at',
])]
class TaskDispute extends Model
{
    protected static function booted(): void
    {
        static::created(function (TaskDispute $dispute): void {
            if (! $dispute->dispute_code) {
                $dispute->dispute_code = '#KN-D'.str_pad((string) $dispute->id, 4, '0', STR_PAD_LEFT);
                $dispute->saveQuietly();
            }
        });
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<TaskApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(TaskApplication::class, 'task_application_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }
}
