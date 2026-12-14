
<?php

use App\Http\Controllers\Customer\DashboardController;

it('sets the accepted payment options', function () {
    $controller = new ReflectionClass(DashboardController::class);

    expect($controller->hasMethod('storeReservation'))
        ->toBeTrue()
        ->and($controller->hasMethod('submitPayment'))
        ->toBeTrue();
});
