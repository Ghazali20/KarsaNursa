<?php

namespace App\Services;

use App\Models\Business;
use App\Models\TaskReview;
use App\Models\WorkerProfile;

class RatingService
{
    /**
     * Hitung ulang rata-rata rating dan jumlah ulasan untuk Worker atau UMKM.
     */
    public static function recalculateForUser(int $revieweeId, string $reviewerRole): void
    {
        $stats = TaskReview::query()
            ->where('reviewee_id', $revieweeId)
            ->where('reviewer_role', $reviewerRole)
            ->selectRaw('COUNT(*) as total_count, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        $count = (int) ($stats?->getAttribute('total_count') ?? 0);
        $avg = round((float) ($stats?->getAttribute('avg_rating') ?? 0), 2);

        if ($reviewerRole === 'employer') {
            WorkerProfile::query()
                ->where('user_id', $revieweeId)
                ->update([
                    'rating_avg' => $avg,
                    'rating_count' => $count,
                ]);
        } elseif ($reviewerRole === 'worker') {
            Business::query()
                ->where('user_id', $revieweeId)
                ->update([
                    'rating_avg' => $avg,
                    'rating_count' => $count,
                ]);
        }
    }
}
