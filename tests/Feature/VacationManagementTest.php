<?php

use App\Models\Customer;
use App\Models\Reservation;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create(['role' => 'owner']);
    $this->customer = Customer::create([
        'customer_code' => 'CUS-VAC-001',
        'full_name' => 'Vacation Conflict Customer',
        'contact_number' => '09171230000',
        'status' => 'active',
    ]);
    $this->reservation = Reservation::create([
        'reservation_code' => 'GR-VAC-001',
        'customer_id' => $this->customer->id,
        'pickup_date' => today()->addDays(4)->toDateString(),
        'return_date' => today()->addDays(5)->toDateString(),
        'status' => 'pending',
        'grand_total' => 2500,
        'balance' => 2500,
    ]);
});

it('returns affected reservation details before an owner saves an overlapping vacation', function () {
    $this->actingAs($this->owner)
        ->postJson(route('owner.vacations.conflicts'), [
            'start_date' => today()->addDays(5)->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
        ])
        ->assertOk()
        ->assertJsonPath('reservations.0.code', 'GR-VAC-001')
        ->assertJsonPath('reservations.0.customer', 'Vacation Conflict Customer');

    $this->actingAs($this->owner)
        ->from(route('owner.vacations'))
        ->post(route('owner.vacations.store'), [
            'start_date' => today()->addDays(5)->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
            'is_active' => '1',
            'conflicts_reviewed' => '0',
        ])
        ->assertSessionHasErrors('conflicts');
});

it('preserves existing reservations when an owner confirms a conflicting vacation schedule', function () {
    $review = $this->actingAs($this->owner)
        ->postJson(route('owner.vacations.conflicts'), [
            'start_date' => today()->addDays(5)->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
        ])->json();

    $this->actingAs($this->owner)
        ->from(route('owner.vacations'))
        ->post(route('owner.vacations.store'), [
            'start_date' => today()->addDays(5)->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
            'description' => 'Annual closure',
            'is_active' => '1',
            'conflicts_reviewed' => '1',
            'review_token' => $review['review_token'],
        ])
        ->assertRedirect(route('owner.vacations'))
        ->assertSessionHas('success');

    expect(Reservation::findOrFail($this->reservation->id)->status)->toBe('pending')
        ->and(\App\Models\VacationPeriod::count())->toBe(1);
});
