<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Gown;
use App\Models\Reservation;
use App\Models\ReservationIdentityReview;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->customerUser = User::factory()->create(['role' => 'customer']);
    $category = Category::create(['name' => 'Formal gowns']);
    $this->gown = Gown::create([
        'category_id' => $category->id,
        'gown_code' => 'GWN-ID-001',
        'name' => 'Identity test gown',
        'rental_price' => 2500,
        'security_deposit' => 0,
        'status' => 'available',
    ]);
    SystemSetting::create(['setting_key' => 'late_fee_per_day', 'setting_value' => '150']);
    $this->identityReservationData = [
        'contact_number' => '09171234567',
        'pickup_date' => today()->addDays(3)->toDateString(),
        'return_date' => today()->addDays(4)->toDateString(),
        'payment_method' => 'cash',
        'payment_option' => 'downpayment',
        'payment_amount' => '600',
        'agreement_accepted' => '1',
        'identity_consent' => '1',
        'government_id' => UploadedFile::fake()->image('government-id.jpg'),
        'customer_selfie' => UploadedFile::fake()->image('customer-selfie.jpg'),
    ];
});

function submitIdentityReservation($test, array $overrides = [])
{
    return $test->actingAs($test->customerUser)
        ->withSession(['reservation_cart' => [$test->gown->id]])
        ->post(route('customer.reserve.store'), array_replace($test->identityReservationData, $overrides));
}

it('requires both identity images and explicit consent', function () {
    submitIdentityReservation($this, ['government_id' => null])->assertSessionHasErrors('government_id');
    expect(Reservation::count())->toBe(0);

    submitIdentityReservation($this, ['customer_selfie' => null])->assertSessionHasErrors('customer_selfie');
    expect(Reservation::count())->toBe(0);

    submitIdentityReservation($this, ['identity_consent' => null])->assertSessionHasErrors('identity_consent');
    expect(Reservation::count())->toBe(0);
});

it('accepts valid private identity images and starts verification as pending', function () {
    submitIdentityReservation($this)->assertRedirect();

    $reservation = Reservation::firstOrFail();
    expect($reservation->identity_verification_status)->toBe('pending')
        ->and($reservation->identity_consent_at)->not->toBeNull()
        ->and(Storage::disk('local')->exists($reservation->government_id_photo_path))->toBeTrue()
        ->and(Storage::disk('local')->exists($reservation->customer_selfie_photo_path))->toBeTrue()
        ->and($reservation->government_id_photo_path)->not->toContain('http')
        ->and($reservation->identityReviews)->toHaveCount(1);
});

it('rejects non-image and oversized identity uploads', function () {
    $this->from(route('customer.reserve'));
    submitIdentityReservation($this, [
        'government_id' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('government_id');

    submitIdentityReservation($this, [
        'government_id' => UploadedFile::fake()->image('large-id.jpg')->size(4097),
    ])->assertSessionHasErrors('government_id');

    submitIdentityReservation($this, [
        'customer_selfie' => UploadedFile::fake()->image('large-selfie.jpg')->size(4097),
    ])->assertSessionHasErrors('customer_selfie');

    expect(Reservation::count())->toBe(0);
});

it('lets an owner verify a submission and records reviewer history', function () {
    submitIdentityReservation($this);
    $reservation = Reservation::firstOrFail();
    $owner = User::factory()->create(['role' => 'owner']);

    $this->actingAs($owner)
        ->post(route('owner.reservations.identity-review', $reservation), ['status' => 'verified'])
        ->assertRedirect();

    $reservation->refresh();
    expect($reservation->identity_verification_status)->toBe('verified')
        ->and($reservation->identity_reviewer_id)->toBe($owner->id)
        ->and($reservation->identity_reviewed_at)->not->toBeNull()
        ->and($reservation->identityReviews()->where('status', 'verified')->exists())->toBeTrue();

    $this->actingAs($owner)
        ->patch(route('owner.reservations.update', $reservation), ['status' => 'confirmed'])
        ->assertRedirect();
    expect($reservation->fresh()->status)->toBe('confirmed');
});

it('requires explanations when rejecting or requesting resubmission', function () {
    submitIdentityReservation($this);
    $reservation = Reservation::firstOrFail();
    $employee = User::factory()->create(['role' => 'employee']);

    $this->actingAs($employee)
        ->post(route('employee.reservations.identity-review', $reservation), ['status' => 'rejected'])
        ->assertSessionHasErrors('reason');

    $this->post(route('employee.reservations.identity-review', $reservation), [
        'status' => 'requires_resubmission',
        'reason' => 'Please upload a sharper selfie.',
    ])->assertRedirect();

    $reservation->refresh();
    expect($reservation->identity_verification_status)->toBe('requires_resubmission')
        ->and($reservation->identity_review_reason)->toBe('Please upload a sharper selfie.');
});

it('records an authorized rejection and its required explanation', function () {
    submitIdentityReservation($this);
    $reservation = Reservation::firstOrFail();
    $owner = User::factory()->create(['role' => 'owner']);

    $this->actingAs($owner)
        ->post(route('owner.reservations.identity-review', $reservation), [
            'status' => 'rejected',
            'reason' => 'The submitted ID image is unreadable.',
        ])
        ->assertRedirect();

    expect($reservation->fresh()->identity_verification_status)->toBe('rejected')
        ->and($reservation->fresh()->identity_review_reason)->toBe('The submitted ID image is unreadable.')
        ->and($reservation->identityReviews()->where('status', 'rejected')->value('reason'))->toBe('The submitted ID image is unreadable.');
});

it('allows customers to replace an image only after resubmission is requested', function () {
    submitIdentityReservation($this);
    $reservation = Reservation::firstOrFail();
    $oldIdPath = $reservation->government_id_photo_path;
    $oldSelfiePath = $reservation->customer_selfie_photo_path;

    $this->actingAs($this->customerUser)
        ->post(route('customer.reservations.identity-resubmission', $reservation), [
            'government_id' => UploadedFile::fake()->image('premature-replacement.png'),
            'identity_consent' => '1',
        ])
        ->assertUnprocessable();

    $reservation->update(['identity_verification_status' => 'requires_resubmission']);

    $this->actingAs($this->customerUser)
        ->post(route('customer.reservations.identity-resubmission', $reservation), [
            'government_id' => UploadedFile::fake()->image('replacement-id.png'),
            'identity_consent' => '1',
        ])
        ->assertRedirect(route('customer.reservations.show', $reservation));

    $reservation->refresh();
    expect($reservation->identity_verification_status)->toBe('pending')
        ->and($reservation->government_id_photo_path)->not->toBe($oldIdPath)
        ->and($reservation->customer_selfie_photo_path)->toBe($oldSelfiePath)
        ->and(Storage::disk('local')->exists($oldIdPath))->toBeFalse()
        ->and(ReservationIdentityReview::where('reservation_id', $reservation->id)->where('status', 'pending')->count())->toBe(2);
});

it('does not allow customers to change an already verified identity submission', function () {
    submitIdentityReservation($this);
    $reservation = Reservation::firstOrFail();
    $reservation->update(['identity_verification_status' => 'verified']);

    $this->actingAs($this->customerUser)
        ->post(route('customer.reservations.identity-resubmission', $reservation), [
            'customer_selfie' => UploadedFile::fake()->image('changed-selfie.png'),
            'identity_consent' => '1',
        ])
        ->assertUnprocessable();

    expect($reservation->fresh()->identity_verification_status)->toBe('verified')
        ->and($reservation->identityReviews()->where('status', 'pending')->count())->toBe(1);
});

it('prevents customers from reviewing identity and blocks confirmation until verified', function () {
    submitIdentityReservation($this);
    $reservation = Reservation::firstOrFail();

    $this->actingAs($this->customerUser)
        ->post(route('owner.reservations.identity-review', $reservation), ['status' => 'verified'])
        ->assertForbidden();

    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner)
        ->patch(route('owner.reservations.update', $reservation), [
            'status' => 'confirmed',
            'pickup_date' => $reservation->pickup_date->toDateString(),
            'return_date' => $reservation->return_date->toDateString(),
        ])
        ->assertSessionHasErrors('status');

    expect($reservation->fresh()->status)->toBe('pending');
});

it('prevents a reviewer from approving their own customer identity submission', function () {
    submitIdentityReservation($this);
    $reservation = Reservation::firstOrFail();
    $this->customerUser->update(['role' => 'owner']);

    $this->actingAs($this->customerUser->fresh())
        ->post(route('owner.reservations.identity-review', $reservation), ['status' => 'verified'])
        ->assertForbidden();

    expect($reservation->fresh()->identity_verification_status)->toBe('pending');
});

it('keeps identity images private to owner and employee reviewers', function () {
    submitIdentityReservation($this);
    $reservation = Reservation::firstOrFail();

    $this->actingAs($this->customerUser)
        ->get(route('reservations.collateral-photo', [$reservation, 'selfie']))
        ->assertForbidden();

    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner)
        ->get(route('reservations.collateral-photo', [$reservation, 'selfie']))
        ->assertOk();

    $this->actingAs($owner)
        ->get(route('owner.reservations.show', $reservation))
        ->assertOk()
        ->assertSee('Customer identity verification')
        ->assertSee(route('reservations.collateral-photo', [$reservation, 'digital']), false)
        ->assertSee(route('reservations.collateral-photo', [$reservation, 'selfie']), false);
});

it('displays pending and resubmission instructions to the customer', function () {
    submitIdentityReservation($this);
    $reservation = Reservation::firstOrFail();

    $this->actingAs($this->customerUser)
        ->get(route('customer.reservations.show', $reservation))
        ->assertOk()
        ->assertSee('Identity verification')
        ->assertSee('waiting for manual staff review');

    $reservation->update([
        'identity_verification_status' => 'requires_resubmission',
        'identity_review_reason' => 'Please use a clearer selfie.',
    ]);
    $this->get(route('customer.reservations.show', $reservation))
        ->assertOk()
        ->assertSee('Please use a clearer selfie.')
        ->assertSee('Submit replacement images');
});

it('securely deletes expired selfies according to the configured retention period', function () {
    submitIdentityReservation($this);
    $reservation = Reservation::firstOrFail();
    $selfiePath = $reservation->customer_selfie_photo_path;
    $idPath = $reservation->government_id_photo_path;
    $reservation->forceFill(['created_at' => now()->subDays(366)])->save();
    config(['reservation_verification.selfie_retention_days' => 365]);

    Artisan::call('reservations:prune-selfies');

    expect($reservation->fresh()->customer_selfie_photo_path)->toBeNull()
        ->and(Storage::disk('local')->exists($selfiePath))->toBeFalse()
        ->and(Storage::disk('local')->exists($idPath))->toBeTrue();
});
