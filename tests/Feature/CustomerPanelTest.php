<?php

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('customers can access the customer panel with the customer guard', function () {
    $customer = Customer::factory()->create();

    $this->actingAs($customer, 'customer')
        ->get('/customer')
        ->assertOk();
});

test('web users are redirected to the customer login page', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'web')
        ->get('/customer')
        ->assertRedirect(route('filament.customer.auth.login'));
});

test('database seeder creates five customers with password 1234', function () {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('customers', 5);

    expect(Customer::query()->get()->every(
        fn (Customer $customer): bool => Hash::check('1234', $customer->password),
    ))->toBeTrue();
});