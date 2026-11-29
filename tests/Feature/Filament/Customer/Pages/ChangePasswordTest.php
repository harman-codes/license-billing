<?php

use App\Filament\Customer\Pages\ChangePassword;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('customers can change their password after confirming their current password', function () {
    $customer = Customer::factory()->create();

    $this->actingAs($customer, 'customer')
        ->get(ChangePassword::getUrl(panel: 'customer'))
        ->assertOk();

    Livewire::test(ChangePassword::class)
        ->fillForm([
            'current_password' => '1234',
            'password' => 'new-customer-password',
            'password_confirmation' => 'new-customer-password',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $customer->refresh();

    expect(Hash::check('new-customer-password', $customer->password))->toBeTrue();
    expect(Hash::check('1234', $customer->password))->toBeFalse();
});

test('customers cannot change their password with an incorrect current password', function () {
    $customer = Customer::factory()->create();

    $this->actingAs($customer, 'customer');

    Livewire::test(ChangePassword::class)
        ->fillForm([
            'current_password' => 'incorrect-password',
            'password' => 'new-customer-password',
            'password_confirmation' => 'new-customer-password',
        ])
        ->call('save')
        ->assertHasFormErrors(['current_password' => 'current_password'])
        ->assertNotNotified();

    expect(Hash::check('1234', $customer->refresh()->password))->toBeTrue();
});

test('customers cannot change their password when confirmation does not match', function () {
    $customer = Customer::factory()->create();

    $this->actingAs($customer, 'customer');

    Livewire::test(ChangePassword::class)
        ->fillForm([
            'current_password' => '1234',
            'password' => 'new-customer-password',
            'password_confirmation' => 'different-password',
        ])
        ->call('save')
        ->assertHasFormErrors(['password' => 'same'])
        ->assertNotNotified();

    expect(Hash::check('1234', $customer->refresh()->password))->toBeTrue();
});

test('customers must provide all password fields before changing their password', function () {
    $customer = Customer::factory()->create();

    $this->actingAs($customer, 'customer');

    Livewire::test(ChangePassword::class)
        ->fillForm([
            'current_password' => '',
            'password' => '',
            'password_confirmation' => '',
        ])
        ->call('save')
        ->assertHasFormErrors([
            'current_password' => 'required',
            'password' => 'required',
            'password_confirmation' => 'required',
        ])
        ->assertNotNotified();

    expect(Hash::check('1234', $customer->refresh()->password))->toBeTrue();
});
