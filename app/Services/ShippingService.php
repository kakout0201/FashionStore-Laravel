<?php

namespace App\Services;

class ShippingService
{
    public const WAREHOUSE_CITY = 'Thành phố Hồ Chí Minh';

    public const INTRACITY_FEE = 20000;
    public const INTERCITY_FEE = 30000;

    public function calculateShippingFee(?string $recipientCity): float
    {
        if ($recipientCity === null || trim($recipientCity) === '') {
            return self::INTERCITY_FEE;
        }

        $recipient = mb_strtolower($this->normalizeCityName($recipientCity));
        $warehouse = mb_strtolower($this->normalizeCityName(self::WAREHOUSE_CITY));

        return $recipient === $warehouse ? self::INTRACITY_FEE : self::INTERCITY_FEE;
    }

    private function normalizeCityName(?string $cityName): string
    {
        if ($cityName === null || trim($cityName) === '') {
            return '';
        }

        $normalized = trim($cityName);

        foreach (['Tỉnh ', 'Thành phố ', 'TP. ', 'TP ', 'Tp. ', 'Tp '] as $prefix) {
            if (mb_stripos($normalized, $prefix) === 0) {
                return trim(mb_substr($normalized, mb_strlen($prefix)));
            }
        }

        return $normalized;
    }

    public function getShippingMethodDescription(): string
    {
        return 'Giao hàng trong 3-5 ngày làm việc';
    }
}
