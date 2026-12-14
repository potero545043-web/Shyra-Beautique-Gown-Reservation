
<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class);

it('hashes the user password before storage', function () {
    $user = new User();

    $user->password = 'Employee123!';

    expect($user->password)
        ->not->toBe('Employee123!')
        ->and(Hash::check('Employee123!', $user->password))
        ->toBeTrue();
});
