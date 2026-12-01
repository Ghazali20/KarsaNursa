<?php

namespace App\Models;

<<<<<<< HEAD
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'user_name_snapshot',
        'user_role_snapshot',
        'action',
        'subject_type',
        'subject_id',
        'subject_name_snapshot',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];
=======
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * @property int $id
 * @property string|null $log_code
 * @property string $category
 * @property string $title
 * @property string $description
 * @property int|null $actor_id
 * @property string $actor_name
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property bool $is_sensitive
 * @property string|null $ip_address
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'log_code',
    'category',
    'title',
    'description',
    'actor_id',
    'actor_name',
    'subject_type',
    'subject_id',
    'is_sensitive',
    'ip_address',
    'metadata',
])]
class ActivityLog extends Model
{
    protected static function booted(): void
    {
        static::created(function (ActivityLog $log): void {
            if (! $log->log_code) {
                $prefix = self::prefixForCategory($log->category);
                $log->log_code = $prefix.str_pad((string) $log->id, 4, '0', STR_PAD_LEFT);
                $log->saveQuietly();
            }
        });
    }

    public static function prefixForCategory(string $category): string
    {
        return match ($category) {
            'verification' => 'ADM-',
            'moderation' => 'MOD-',
            'ledger' => 'LED-',
            'dispute' => 'DSP-',
            default => 'SYS-',
        };
    }

    /**
     * Catat jejak audit secara aman tanpa mengganggu alur utama aplikasi.
     *
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        string $category,
        string $title,
        string $description,
        ?User $actor = null,
        ?Model $subject = null,
        bool $isSensitive = false,
        array $metadata = [],
        ?string $ipAddress = null,
    ): ?self {
        try {
            $subjectId = $subject?->getKey();

            return self::query()->create([
                'category' => $category,
                'title' => $title,
                'description' => $description,
                'actor_id' => $actor?->id,
                'actor_name' => $actor !== null ? $actor->name : 'Sistem',
                'subject_type' => $subject !== null ? $subject::class : null,
                'subject_id' => is_numeric($subjectId) ? (int) $subjectId : null,
                'is_sensitive' => $isSensitive,
                'ip_address' => $ipAddress ?? request()->ip(),
                'metadata' => $metadata !== [] ? $metadata : null,
            ]);
        } catch (Throwable) {
            return null;
        }
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
>>>>>>> f41ae4a6bbc90987bd6e36b448549f05b1d464df

    protected function casts(): array
    {
        return [
<<<<<<< HEAD
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    /**
     * Pengguna yang melakukan aktivitas.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
=======
            'is_sensitive' => 'boolean',
            'metadata' => 'array',
        ];
    }
>>>>>>> f41ae4a6bbc90987bd6e36b448549f05b1d464df
}
