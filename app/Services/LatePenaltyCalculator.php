<?php

namespace App\Services;

use App\Enums\TaskPaymentStatus;
use Carbon\CarbonInterface;

class LatePenaltyCalculator
{
    /**
     * Hitung rincian keterlambatan dan potongan upah progresif:
     * - Tidak terlambat (<= 0 menit): 0%
     * - Jam pertama (1 - 60 menit): 5%
     * - Tiap jam berikutnya (ceil(late_minutes / 60)): +2% per jam, maksimal 50%
     *
     * @return array{
     *     base_wage: int,
     *     late_minutes: int,
     *     late_penalty_percent: int,
     *     late_penalty_amount: int,
     *     net_wage: int,
     *     admin_fee: int,
     *     total_paid_by_employer: int,
     *     is_late: bool,
     *     late_duration_label: string
     * }
     */
    public static function calculate(int $baseWage, ?CarbonInterface $endsAt, ?CarbonInterface $submittedAt): array
    {
        $baseWage = max(0, $baseWage);

        if ($endsAt === null || $submittedAt === null || $submittedAt->lessThanOrEqualTo($endsAt)) {
            $adminFee = TaskPaymentStatus::calculateAdminFee($baseWage);

            return [
                'base_wage' => $baseWage,
                'late_minutes' => 0,
                'late_penalty_percent' => 0,
                'late_penalty_amount' => 0,
                'net_wage' => $baseWage,
                'admin_fee' => $adminFee,
                'total_paid_by_employer' => $baseWage + $adminFee,
                'is_late' => false,
                'late_duration_label' => 'Tepat Waktu',
            ];
        }

        $secondsLate = (int) $endsAt->diffInSeconds($submittedAt);
        $lateMinutes = max(1, (int) ceil($secondsLate / 60));
        $lateHoursCeil = (int) ceil($lateMinutes / 60);
        $latePenaltyPercent = min(50, 5 + (($lateHoursCeil - 1) * 2));
        $latePenaltyAmount = (int) round($baseWage * ($latePenaltyPercent / 100));
        $netWage = max(0, $baseWage - $latePenaltyAmount);
        $adminFee = TaskPaymentStatus::calculateAdminFee($netWage);

        return [
            'base_wage' => $baseWage,
            'late_minutes' => $lateMinutes,
            'late_penalty_percent' => $latePenaltyPercent,
            'late_penalty_amount' => $latePenaltyAmount,
            'net_wage' => $netWage,
            'admin_fee' => $adminFee,
            'total_paid_by_employer' => $netWage + $adminFee,
            'is_late' => true,
            'late_duration_label' => self::formatLateDuration($lateMinutes),
        ];
    }

    public static function formatLateDuration(int $lateMinutes): string
    {
        if ($lateMinutes <= 0) {
            return 'Tepat Waktu';
        }

        $hours = intdiv($lateMinutes, 60);
        $minutes = $lateMinutes % 60;

        if ($hours > 0 && $minutes > 0) {
            return "{$hours} jam {$minutes} menit";
        }

        if ($hours > 0) {
            return "{$hours} jam";
        }

        return "{$minutes} menit";
    }
}
