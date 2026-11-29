<?php

namespace Database\Factories;

use App\Enums\LicenseValidity;
use App\Models\Customer;
use App\Models\License;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<License>
 */
class LicenseFactory extends Factory
{
    public function definition(): array
    {
        $licenseKey = 'LIC-'.Str::upper(Str::random(48));

        return [
            'customer_id' => Customer::factory(),
            'validity' => fake()->randomElement(LicenseValidity::cases()),
            'license_key' => $licenseKey,
            'key_hash' => hash('sha256', $licenseKey),
            'starts_at' => null,
            'expires_at' => null,
            'revoked_at' => null,
            'last_validated_at' => null,
        ];
    }
}