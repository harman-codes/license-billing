<?php

use App\Models\Customer;
use App\Models\License;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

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

test('administrators cannot access standalone license pages', function () {
    $this->actingAs(User::factory()->create(), 'web');

    $this->get('/admin/licenses')->assertNotFound();
    $this->get('/admin/licenses/create')->assertNotFound();
});