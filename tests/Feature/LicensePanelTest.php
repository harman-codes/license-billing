<?php

use App\Enums\LicenseValidity;
use App\Filament\Resources\Licenses\Pages\CreateLicense;
use App\Models\Customer;
use App\Models\License;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('administrators can issue a license for a customer', function () {
    $customer = Customer::factory()->create();

    $this->actingAs(User::factory()->create(), 'web');

    Livewire::test(CreateLicense::class)
        ->fillForm([
            'customer_id' => $customer->id,
            'validity' => LicenseValidity::ThirtyDays->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $license = License::query()->sole();

    expect($license->customer_id)->toBe($customer->id);
    expect($license->validity)->toBe(LicenseValidity::ThirtyDays);
    expect($license->starts_at)->toBeNull();
    expect($license->expires_at)->toBeNull();
    expect(hash('sha256', $license->license_key))->toBe($license->key_hash);

    $this->assertDatabaseMissing('licenses', [
        'id' => $license->id,
        'license_key' => $license->license_key,
    ]);
});

test('customers can only view and copy their own license keys', function () {
    $customer = Customer::factory()->create();
    $otherCustomer = Customer::factory()->create();
    $ownedLicense = License::factory()->for($customer)->create();
    $otherLicense = License::factory()->for($otherCustomer)->create();

    $this->actingAs($customer, 'customer')
        ->get(route('filament.customer.resources.licenses.index'))
        ->assertOk()
        ->assertSee($ownedLicense->license_key)
        ->assertDontSee($otherLicense->license_key);
});

test('customers cannot access the administrator license resource', function () {
    $this->actingAs(Customer::factory()->create(), 'customer')
        ->get(route('filament.admin.resources.licenses.create'))
        ->assertRedirect(route('filament.admin.auth.login'));
});