<?php

use App\Services\BookingPriceService;

test('menghitung harga normal tanpa diskon untuk durasi di bawah tiga jam', function () {
    $service = new BookingPriceService;

    expect($service->calculate(100000, 1))->toBe(100000)
        ->and($service->calculate(100000, 2))->toBe(200000);
});

test('memberikan diskon 10 persen untuk durasi minimal tiga jam', function () {
    $service = new BookingPriceService;

    expect($service->calculate(100000, 3))->toBe(270000)
        ->and($service->calculate(100000, 4))->toBe(360000)
        ->and($service->calculate(150000, 3))->toBe(405000);
});
