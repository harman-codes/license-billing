<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Harmandeep Singh',
            'email' => 'harman@redwavesmedia.com',
            'password' => 1234,
        ]);

//        Customer::factory(5)->create();

//        $this->call(LicenseSeeder::class);
    }
}
