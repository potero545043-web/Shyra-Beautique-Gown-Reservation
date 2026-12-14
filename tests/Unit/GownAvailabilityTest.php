
<?php

use App\Http\Controllers\Customer\DashboardController;
use Illuminate\Support\Carbon;

test('it blocks a gown until the end of the cleaning buffer', function () {
    $returnDate = Carbon::parse('2026-12-10');

    $blockedThrough = DashboardController::gownBlockedThrough($returnDate);

    expect($blockedThrough->toDateString())->toBe('2026-12-11');
});

test('it does not modify the original return date', function () {
    $returnDate = Carbon::parse('2026-12-10');

    DashboardController::gownBlockedThrough($returnDate);

    expect($returnDate->toDateString())->toBe('2026-12-10');
});

test('it calculates the cleaning buffer correctly for another return date', function () {
    $returnDate = Carbon::parse('2026-12-20');

    $blockedThrough = DashboardController::gownBlockedThrough($returnDate);

    expect($blockedThrough->toDateString())->toBe('2026-12-21');
});
