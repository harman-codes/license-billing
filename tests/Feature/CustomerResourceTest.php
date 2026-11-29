<?php

use App\Enums\LicenseValidity;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Widgets\CustomerLicensesTable;
use App\Models\Customer;
use App\Models\License;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    $licensesTable = Livewire::test(CustomerLicensesTable::class, ['customerId' => $customer->getKey()])
        ->callAction(TestAction::make('createLicense')->table(), data: [
            'validity' => LicenseValidity::ThirtyDays->value,
        ])
        ->assertHasNoFormErrors();

    $license = License::query()->sole();

    expect($license->customer_id)->toBe($customer->id)
        ->and($license->created_by_id)->toBe($admin->id)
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

test('admin users can revoke a license after confirming the row action', function () {
    $admin = User::factory()->create();
    $license = License::factory()->create();
    $licenseKey = $license->license_key;

    $this->actingAs($admin, 'web');

    $licensesTable = Livewire::test(CustomerLicensesTable::class, ['customerId' => $license->customer_id])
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

    Livewire::test(CustomerLicensesTable::class, ['customerId' => $license->customer_id])
        ->assertActionHidden(TestAction::make('revoke')->table($license));

    $license->revoke();

    expect($license->fresh()->revoked_at->toDateTimeString())->toBe($revokedAt->toDateTimeString());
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