<?php

use App\Enums\LicenseValidity;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Models\Customer;
use App\Models\License;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('admin users can view the customer resource', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('filament.admin.resources.customers.index'))
        ->assertOk();
});

test('admin users can create a license from the customer licenses table', function () {
    $admin = User::factory()->create();
    $customer = Customer::factory()->create();

    $this->actingAs($admin, 'web');

    $licensesTable = Livewire::test('customer-licenses-table', ['customerId' => $customer->getKey()])
        ->callAction(TestAction::make('createLicense')->table(), data: [
            'validity' => LicenseValidity::ThirtyDays->value,
        ])
        ->assertHasNoFormErrors();

    $license = License::query()->sole();

    expect($license->customer_id)->toBe($customer->id)
        ->and($license->user_id)->toBe($admin->id)
        ->and($license->user->is($admin))->toBeTrue()
        ->and($license->validity)->toBe(LicenseValidity::ThirtyDays)
        ->and($license->license_key)->not->toBeEmpty()
        ->and($license->key_hash)->toBe(hash('sha256', $license->license_key));

    $licensesTable->assertCanSeeTableRecords([$license]);
});

test('admin users can view customer licenses in a slide-over table without seeing another customer\'s licenses', function () {
    $admin = User::factory()->create();
    $customer = Customer::factory()->create();
    $otherCustomer = Customer::factory()->create();
    $licenses = License::factory()->count(2)->for($customer)->create();
    $otherLicense = License::factory()->for($otherCustomer)->create();

    $this->actingAs($admin, 'web');

    Livewire::test(ListCustomers::class)
        ->mountAction(TestAction::make('licenses')->table($customer))
        ->assertMountedActionModalSee([
            ...$licenses->pluck('license_key')->all(),
            'Create license',
            'License key',
            'Validity',
            'Status',
            'Starts at',
            'Expires at',
        ])
        ->assertSeeHtml('<table')
        ->assertMountedActionModalDontSee($otherLicense->license_key);
});

test('admin users can edit license details without changing the license key', function (
    string $status,
    ?string $startsAt,
    ?string $expiresAt,
    string $expectedStatus,
) {
    $this->travelTo(Carbon::parse('2026-03-01 10:00:00'));

    $license = License::factory()->create();
    $licenseKey = $license->license_key;
    $keyHash = $license->key_hash;

    $this->actingAs(User::factory()->create(), 'web');

    Livewire::test('customer-licenses-table', ['customerId' => $license->customer_id])
        ->mountAction(TestAction::make('edit')->table($license))
        ->assertMountedActionModalSee(['Validity', 'Status', 'Starts at', 'Expires at'])
        ->assertMountedActionModalDontSee(['License key', $licenseKey]);

    Livewire::test('customer-licenses-table', ['customerId' => $license->customer_id])
        ->callAction(TestAction::make('edit')->table($license), data: [
            'validity' => LicenseValidity::OneYear->value,
            'status' => $status,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
        ])
        ->assertHasNoFormErrors();

    $license->refresh();

    expect($license->validity)->toBe(LicenseValidity::OneYear)
        ->and($license->status())->toBe($expectedStatus)
        ->and($license->starts_at?->toDateTimeString())->toBe($startsAt)
        ->and($license->expires_at?->toDateTimeString())->toBe($expiresAt)
        ->and($license->revoked_at?->toDateTimeString())->toBe($status === 'revoked' ? '2026-03-01 10:00:00' : null)
        ->and($license->license_key)->toBe($licenseKey)
        ->and($license->key_hash)->toBe($keyHash);
})->with([
    'pending' => ['pending', null, null, 'pending'],
    'active' => ['active', '2026-03-01 09:00:00', '2027-03-01 09:00:00', 'active'],
    'expired' => ['expired', '2026-02-01 09:00:00', '2026-02-28 09:00:00', 'expired'],
    'expired status with future expiration' => ['expired', '2026-02-01 09:00:00', '2026-03-02 09:00:00', 'active'],
    'revoked' => ['revoked', null, null, 'revoked'],
]);

test('admin users can revoke a license after confirming the row action', function () {
    $admin = User::factory()->create();
    $license = License::factory()->create();
    $licenseKey = $license->license_key;

    $this->actingAs($admin, 'web');

    $licensesTable = Livewire::test('customer-licenses-table', ['customerId' => $license->customer_id])
        ->mountAction(TestAction::make('revoke')->table($license))
        ->assertMountedActionModalSee('Are you sure you want to revoke this license?');

    expect($license->fresh()->revoked_at)->toBeNull();

    $licensesTable->callMountedAction()->assertHasNoFormErrors();

    expect($license->fresh()->revoked_at)->not->toBeNull();
    $this->assertModelExists($license);

    $this->postJson('/api/licenses/validate', ['license_key' => $licenseKey])
        ->assertUnauthorized()
        ->assertJsonPath('valid', false);
});

test('the revoke action is hidden for already revoked licenses', function () {
    $revokedAt = now()->subDay()->startOfSecond();
    $license = License::factory()->create([
        'revoked_at' => $revokedAt,
    ]);

    $this->actingAs(User::factory()->create(), 'web');

    Livewire::test('customer-licenses-table', ['customerId' => $license->customer_id])
        ->assertActionHidden(TestAction::make('revoke')->table($license));

    $license->revoke();

    expect($license->fresh()->revoked_at->toDateTimeString())->toBe($revokedAt->toDateTimeString());
});

test('admin users can reactivate a revoked license after confirming the row action', function () {
    $this->travelTo(Carbon::parse('2026-03-01 10:00:00'));

    $license = License::factory()->create([
        'starts_at' => now()->subDay(),
        'expires_at' => now()->addDay(),
        'revoked_at' => now()->subHour(),
    ]);
    $licenseKey = $license->license_key;
    $startsAt = $license->starts_at->toDateTimeString();
    $expiresAt = $license->expires_at->toDateTimeString();

    $this->actingAs(User::factory()->create(), 'web');

    $licensesTable = Livewire::test('customer-licenses-table', ['customerId' => $license->customer_id])
        ->mountAction(TestAction::make('reactivate')->table($license))
        ->assertMountedActionModalSee('Are you sure you want to reactivate this license?');

    expect($license->fresh()->revoked_at)->not->toBeNull();

    $licensesTable->callMountedAction()->assertHasNoFormErrors();

    $license->refresh();

    expect($license->revoked_at)->toBeNull()
        ->and($license->status())->toBe('active')
        ->and($license->starts_at->toDateTimeString())->toBe($startsAt)
        ->and($license->expires_at->toDateTimeString())->toBe($expiresAt)
        ->and($license->license_key)->toBe($licenseKey);

    $this->postJson('/api/licenses/validate', ['license_key' => $licenseKey])
        ->assertOk()
        ->assertJsonPath('valid', true);
});

test('the reactivate action is hidden for licenses that are not revoked', function () {
    $license = License::factory()->create();

    $this->actingAs(User::factory()->create(), 'web');

    Livewire::test('customer-licenses-table', ['customerId' => $license->customer_id])
        ->assertActionHidden(TestAction::make('reactivate')->table($license));
});

test('admin users see an empty state when a customer has no licenses', function () {
    $customer = Customer::factory()->create();

    $this->actingAs(User::factory()->create(), 'web');

    Livewire::test(ListCustomers::class)
        ->mountAction(TestAction::make('licenses')->table($customer))
        ->assertMountedActionModalSee('No licenses have been created for this customer.')
        ->assertMountedActionModalSee('Create license')
        ->assertSeeHtml('<table');
});

test('admin users can create customers with hashed passwords', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(CreateCustomer::class)
        ->fillForm([
            'name' => 'New Customer',
            'email' => 'new-customer@example.com',
            'password' => 'customer-password',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $customer = Customer::query()->where('email', 'new-customer@example.com')->firstOrFail();

    expect($customer->name)->toBe('New Customer');
    expect(Hash::check('customer-password', $customer->password))->toBeTrue();

    $this->assertDatabaseHas('customers', [
        'id' => $customer->getKey(),
        'business_name' => null,
        'address' => null,
    ]);
});

test('admin users can create customers with business details', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(CreateCustomer::class)
        ->fillForm([
            'name' => 'Business Customer',
            'email' => 'business-customer@example.com',
            'password' => 'customer-password',
            'business_name' => 'Acme Corporation',
            'address' => '123 Market Street',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $customer = Customer::query()->where('email', 'business-customer@example.com')->firstOrFail();

    $this->assertDatabaseHas('customers', [
        'id' => $customer->getKey(),
        'business_name' => 'Acme Corporation',
        'address' => '123 Market Street',
    ]);
});

test('admin users can see customer business details in the customers table', function () {
    $customer = Customer::factory()->create([
        'business_name' => 'Acme Corporation',
        'address' => '123 Market Street',
    ]);

    $this->actingAs(User::factory()->create(), 'web');

    Livewire::test(ListCustomers::class)
        ->assertCanSeeTableRecords([$customer])
        ->assertSee('Acme Corporation')
        ->assertSee('123 Market Street');
});

test('editing a customer without a new password preserves the current password', function () {
    $this->actingAs(User::factory()->create());

    $customer = Customer::factory()->create();

    Livewire::test(EditCustomer::class, ['record' => $customer->getKey()])
        ->fillForm([
            'name' => 'Updated Customer',
            'email' => $customer->email,
            'password' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $customer->refresh();

    expect($customer->name)->toBe('Updated Customer');
    expect(Hash::check('1234', $customer->password))->toBeTrue();
});