<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    protected $fillable = [
        'type',
        'reporter_id',
        'reporter_name_snapshot',
        'reporter_role_snapshot',
        'reported_user_id',
        'reported_user_name_snapshot',
        'task_application_id',
        'task_title_snapshot',
        'worker_id_snapshot',
        'worker_name_snapshot',
        'employer_id_snapshot',
        'employer_name_snapshot',
        'payment_amount_snapshot',
        'category',
        'subject',
        'description',
        'status',
        'assigned_admin_id',
        'admin_resolution_note',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
            'payment_amount_snapshot' => 'integer',
        ];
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

    /** @return BelongsTo<TaskApplication, $this> */
    public function taskApplication(): BelongsTo
    {
        return $this->belongsTo(TaskApplication::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_admin_id');
    }

    /** @return HasMany<ReportEvidence, $this> */
    public function evidences(): HasMany
    {
        return $this->hasMany(ReportEvidence::class);
    }

    /** @return HasMany<ReportAction, $this> */
    public function actions(): HasMany
    {
        return $this->hasMany(ReportAction::class);
    }
}
