<?php

namespace App\Models;

class Voucher extends LegacyModel
{
    public const TYPE_PERCENT = 'Percent';
    public const TYPE_FIXED = 'Fixed';

    protected $table = 'Vouchers';
    protected $primaryKey = 'VoucherID';

    protected function casts(): array
    {
        return [
            'DiscountValue' => 'decimal:2',
            'MaxDiscount' => 'decimal:2',
            'MinOrderAmount' => 'decimal:2',
            'UsageLimit' => 'integer',
            'UsedCount' => 'integer',
            'StartDate' => 'datetime',
            'EndDate' => 'datetime',
            'IsActive' => 'boolean',
            'CreatedAt' => 'datetime',
        ];
    }

    public static function normalizeCode(?string $code): string
    {
        return mb_strtoupper(trim((string) $code));
    }
}
