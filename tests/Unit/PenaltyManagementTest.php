
<?php

use App\Models\Penalty;

it('formats penalty amounts to two decimal places', function () {
    $penalty = new Penalty([
        'penalty_type' => 'damage_fee',
        'amount' => 1250,
        'status' => 'pending',
    ]);

    expect($penalty->amount)->toBe('1250.00');
});
