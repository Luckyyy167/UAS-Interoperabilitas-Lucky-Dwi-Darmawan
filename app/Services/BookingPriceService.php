<?php

namespace App\Services;

class BookingPriceService
{
    private const DISCOUNT_PERCENTAGE = 10;

    private const DISCOUNT_MINIMUM_HOURS = 3;

    /**
     * Calculate the total booking price in rupiah.
     */
    public function calculate(int $pricePerHour, int $durationHours): int
    {
        $subtotal = $pricePerHour * $durationHours;

        if ($durationHours < self::DISCOUNT_MINIMUM_HOURS) {
            return $subtotal;
        }

        return (int) round($subtotal * (100 - self::DISCOUNT_PERCENTAGE) / 100);
    }
}
