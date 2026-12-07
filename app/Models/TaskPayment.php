<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $task_application_id
 * @property int $base_wage
 * @property int $late_minutes
 * @property int $late_penalty_percent
 * @property int $late_penalty_amount
 * @property int $amount
 * @property int $admin_fee
 * @property int $total_paid_by_employer
 * @property string|null $employer_transfer_proof_path
 * @property Carbon|null $admin_validated_at
 * @property int|null $validated_by
 * @property string|null $admin_disbursement_proof_path
 * @property Carbon|null $disbursed_at
 * @property string|null $validation_note
 * @property string $status
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'task_application_id',
    'base_wage',
    'late_minutes',
    'late_penalty_percent',
    'late_penalty_amount',
    'amount',
    'admin_fee',
    'total_paid_by_employer',
    'employer_transfer_proof_path',
    'admin_validated_at',
    'validated_by',
    'admin_disbursement_proof_path',
    'disbursed_at',
    'validation_note',
    'status',
    'paid_at',
])]
class TaskPayment extends Model
{
    /** @return BelongsTo<TaskApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(
            TaskApplication::class,
            'task_application_id',
        );
    }

    /** @return BelongsTo<User, $this> */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    protected function casts(): array
    {
        return [
            'base_wage' => 'integer',
            'late_minutes' => 'integer',
            'late_penalty_percent' => 'integer',
            'late_penalty_amount' => 'integer',
            'amount' => 'integer',
            'admin_fee' => 'integer',
            'total_paid_by_employer' => 'integer',
            'paid_at' => 'datetime',
            'admin_validated_at' => 'datetime',
            'disbursed_at' => 'datetime',
        ];
    }
}
