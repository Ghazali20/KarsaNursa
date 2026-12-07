<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $identity_type
 * @property string|null $address
 * @property list<string>|null $skills
 * @property string|null $bank_name
 * @property string|null $account_number
 * @property string|null $account_holder_name
 * @property float $rating_avg
 * @property int $rating_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id',
    'identity_type',
    'address',
    'bank_name',
    'account_number',
    'account_holder_name',
    'rating_avg',
    'rating_count',
])]
class WorkerProfile extends Model
{
    protected function casts(): array
    {
        return [
            'rating_avg' => 'float',
            'rating_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
