<?php

use App\Models\Gown;

test('it accepts the required gown inventory fields', function () {
    $gown = new Gown([
        'gown_code' => 'GWN-0001',
        'name' => 'Elegant Blue Gown',
        'size' => 'Medium',
        'color' => 'Blue',
        'condition' => 'excellent',
        'status' => 'available',
    ]);

    expect($gown->gown_code)->toBe('GWN-0001')
        ->and($gown->name)->toBe('Elegant Blue Gown')
        ->and($gown->status)->toBe('available');
});

test('it formats gown rental price to two decimal places', function () {
    $gown = new Gown();
    $gown->rental_price = 1500.5;

    expect($gown->rental_price)->toBe('1500.50');
});

test('it formats gown security deposit to two decimal places', function () {
    $gown = new Gown();
    $gown->security_deposit = 500;

    expect($gown->security_deposit)->toBe('500.00');
});
