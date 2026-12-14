
<?php

use App\Http\Controllers\Customer\DashboardController;

it('sets the maximum rental period to three calendar days', function () {
    expect(DashboardController::MAX_RENTAL_DAYS)->toBe(3);
});
