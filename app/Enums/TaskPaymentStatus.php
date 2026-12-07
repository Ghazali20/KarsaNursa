<?php

namespace App\Enums;

enum TaskPaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case PendingEmployerTransfer = 'pending_employer_transfer';
    case PendingAdminValidation = 'pending_admin_validation';
    case ValidatedByAdmin = 'validated_by_admin';
    case Disbursed = 'disbursed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending, self::PendingEmployerTransfer => 'Menunggu Transfer UMKM',
            self::PendingAdminValidation => 'Menunggu Validasi Admin',
            self::ValidatedByAdmin => 'Divalidasi Admin',
            self::Paid, self::Disbursed => 'Ditransfer ke pekerja',
            self::Rejected => 'Perlu Upload Ulang',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** @return list<string> */
    public static function settledValues(): array
    {
        return [
            self::Paid->value,
            self::Disbursed->value,
        ];
    }

    public static function calculateAdminFee(int $workerAmount): int
    {
        return (int) round(max(0, $workerAmount) * 0.05);
    }
}
