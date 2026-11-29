<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\License;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LicenseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Customer::query()->each(function (Customer $customer): void {
            License::factory()->for($customer)->create();
        });
    }
}