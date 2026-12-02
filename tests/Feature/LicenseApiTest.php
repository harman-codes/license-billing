<?php

use App\Enums\LicenseValidity;
use App\Models\License;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

const INSTALLATION_ID = 'f94c0c90-633e-4e16-a3a6-c0b8d2e9710b';

test('license validation activates a key and calculates its expiry from the selected validity', function (LicenseValidity $validity, string $expectedExpiry) {
    $this->travelTo(Carbon::parse('2026-03-01 10:00:00'));

    $license = License::factory()->create([
        'validity' => $validity,
    ]);
    $licenseKey = $license->license_key;

    $this->postJson('/api/licenses/validate', [
        'license_key' => $licenseKey,
        'installation_id' => INSTALLATION_ID,
    ])
        ->assertOk()
        ->assertJsonPath('valid', true)
        ->assertJsonPath('license.validity', $validity->value)
        ->assertJsonPath('license.status', 'active')
        ->assertJsonPath('license.starts_at', '2026-03-01T10:00:00+00:00')
        ->assertJsonPath('license.expires_at', $expectedExpiry);

    $license->refresh();

    expect($license->starts_at->toIso8601String())->toBe('2026-03-01T10:00:00+00:00');
    expect($license->expires_at->toIso8601String())->toBe($expectedExpiry);
})->with([
    'one day' => [LicenseValidity::OneDay, '2026-03-02T10:00:00+00:00'],
    'three days' => [LicenseValidity::ThreeDays, '2026-03-04T10:00:00+00:00'],
    'seven days' => [LicenseValidity::SevenDays, '2026-03-08T10:00:00+00:00'],
    'fifteen days' => [LicenseValidity::FifteenDays, '2026-03-16T10:00:00+00:00'],
    'thirty days' => [LicenseValidity::ThirtyDays, '2026-03-31T10:00:00+00:00'],
    'half yearly' => [LicenseValidity::HalfYearly, '2026-09-01T10:00:00+00:00'],
    'one year' => [LicenseValidity::OneYear, '2027-03-01T10:00:00+00:00'],
]);

test('custom licenses activate without an automatic expiry', function () {
    $this->travelTo(Carbon::parse('2026-03-01 10:00:00'));

    $license = License::factory()->create([
        'validity' => LicenseValidity::Custom,
    ]);

    $this->postJson('/api/licenses/validate', [
        'license_key' => $license->license_key,
        'installation_id' => INSTALLATION_ID,
    ])
        ->assertOk()
        ->assertJsonPath('valid', true)
        ->assertJsonPath('license.validity', 'custom')
        ->assertJsonPath('license.status', 'active')
        ->assertJsonPath('license.expires_at', null);

    $this->postJson('/api/licenses/validate', [
        'license_key' => $license->license_key,
        'installation_id' => INSTALLATION_ID,
    ])
        ->assertOk()
        ->assertJsonPath('license.status', 'active')
        ->assertJsonPath('license.expires_at', null);
});

test('revalidating an activated license preserves its original dates', function () {
    $this->travelTo(Carbon::parse('2026-03-01 10:00:00'));

    $license = License::factory()->create([
        'validity' => LicenseValidity::ThreeDays,
    ]);
    $licenseKey = $license->license_key;

    $this->postJson('/api/licenses/validate', [
        'license_key' => $licenseKey,
        'installation_id' => INSTALLATION_ID,
    ])->assertOk();
    $firstStart = $license->fresh()->starts_at->toIso8601String();
    $firstExpiry = $license->fresh()->expires_at->toIso8601String();

    $this->travelTo(Carbon::parse('2026-03-02 10:00:00'));

    $this->postJson('/api/licenses/validate', [
        'license_key' => $licenseKey,
        'installation_id' => INSTALLATION_ID,
    ])->assertOk();

    $license->refresh();

    expect($license->starts_at->toIso8601String())->toBe($firstStart);
    expect($license->expires_at->toIso8601String())->toBe($firstExpiry);
    expect($license->last_validated_at->toIso8601String())->toBe('2026-03-02T10:00:00+00:00');
});

test('license validation rejects a different installation after activation', function () {
    $license = License::factory()->create();
    $licenseKey = $license->license_key;

    $this->postJson('/api/licenses/validate', [
        'license_key' => $licenseKey,
        'installation_id' => INSTALLATION_ID,
    ])->assertOk();
    $lastValidatedAt = $license->fresh()->last_validated_at->toIso8601String();

    $this->postJson('/api/licenses/validate', [
        'license_key' => $licenseKey,
        'installation_id' => 'c8d6d1b3-a0a7-4e4e-b41b-7ca57ab6b113',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('valid', false);

    expect($license->fresh()->last_validated_at->toIso8601String())->toBe($lastValidatedAt);
});

test('license validation rejects expired keys without updating their validation time', function () {
    $license = License::factory()->create([
        'starts_at' => now()->subDays(3),
        'expires_at' => now(),
    ]);

    $this->postJson('/api/licenses/validate', [
        'license_key' => $license->license_key,
        'installation_id' => INSTALLATION_ID,
    ])
        ->assertUnauthorized()
        ->assertJsonPath('valid', false);

    $this->assertDatabaseHas('licenses', [
        'id' => $license->id,
        'last_validated_at' => null,
    ]);
});

test('license validation rejects revoked keys', function () {
    $license = License::factory()->create([
        'revoked_at' => now(),
    ]);

    $this->postJson('/api/licenses/validate', [
        'license_key' => $license->license_key,
        'installation_id' => INSTALLATION_ID,
    ])
        ->assertUnauthorized()
        ->assertJsonPath('valid', false);
});

test('license validation returns an error when the key is missing', function () {
    $this->postJson('/api/licenses/validate')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('license_key');
});

test('license validation requires an installation id', function () {
    $license = License::factory()->create();

    $this->postJson('/api/licenses/validate', ['license_key' => $license->license_key])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('installation_id');
});

test('license validation rejects an invalid installation id', function () {
    $license = License::factory()->create();

    $this->postJson('/api/licenses/validate', [
        'license_key' => $license->license_key,
        'installation_id' => 'not-a-uuid',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('installation_id');
});

test('license validation rejects an unknown key', function () {
    $this->postJson('/api/licenses/validate', [
        'license_key' => 'LIC-not-a-real-key',
        'installation_id' => INSTALLATION_ID,
    ])
        ->assertUnauthorized()
        ->assertJsonPath('valid', false);
});
