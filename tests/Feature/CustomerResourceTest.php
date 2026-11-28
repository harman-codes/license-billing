<?php

use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Models\Customer;
use App\Models\User;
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