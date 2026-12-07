<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $task_application_id
 * @property int $task_id
 * @property int $reviewer_id
 * @property int $reviewee_id
 * @property string $reviewer_role
 * @property int $rating
 * @property string|null $comment
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'task_application_id',
    'task_id',
    'reviewer_id',
    'reviewee_id',
    'reviewer_role',
    'rating',
    'comment',
])]
class TaskReview extends Model
{
    /** @return BelongsTo<TaskApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(TaskApplication::class, 'task_application_id');
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }
}
