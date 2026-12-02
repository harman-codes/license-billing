<?php

namespace App\Models;

use App\Enums\LicenseValidity;
use Database\Factories\LicenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['customer_id', 'user_id', 'validity'])]
#[Hidden(['license_key', 'key_hash', 'installation_hash'])]
class License extends Model
{
    /** @use HasFactory<LicenseFactory> */
    use HasFactory, HasUuids;

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function issue(Customer $customer, LicenseValidity $validity, User $user): self
    {
        $licenseKey = 'LIC-'.Str::upper(Str::random(48));

        $license = new self([
            'customer_id' => $customer->getKey(),
            'user_id' => $user->getKey(),
            'validity' => $validity,
        ]);
        $license->license_key = $licenseKey;
        $license->key_hash = hash('sha256', $licenseKey);
        $license->save();

        return $license;
    }

    public static function authenticateKey(string $licenseKey, string $installationId): ?self
    {
        $installationHash = hash('sha256', $installationId);

        return DB::transaction(function () use ($licenseKey, $installationHash): ?self {
            $license = self::query()
                ->where('key_hash', hash('sha256', $licenseKey))
                ->lockForUpdate()
                ->first();

            if ($license === null || $license->revoked_at !== null) {
                return null;
            }

            if ($license->installation_hash !== null && ! hash_equals($license->installation_hash, $installationHash)) {
                return null;
            }

            $now = now();

            if ($license->starts_at !== null && (
                $license->expires_at?->lessThanOrEqualTo($now)
                ?? $license->validity !== LicenseValidity::Custom
            )) {
                return null;
            }

            if ($license->installation_hash === null) {
                $license->installation_hash = $installationHash;
            }

            if ($license->starts_at === null) {
                $license->starts_at = $now;
                $license->expires_at = $license->validity->expiresAt($now);
            }

            $license->last_validated_at = $now;
            $license->save();

            return $license->load('customer');
        });
    }

    public function status(): string
    {
        if ($this->revoked_at !== null) {
            return 'revoked';
        }

        if ($this->starts_at === null) {
            return 'pending';
        }

        if ($this->expires_at?->lessThanOrEqualTo(now()) ?? $this->validity !== LicenseValidity::Custom) {
            return 'expired';
        }

        return 'active';
    }

    public function revoke(): void
    {
        if ($this->revoked_at !== null) {
            return;
        }

        $this->revoked_at = now();
        $this->save();
    }

    public function reactivate(): void
    {
        if ($this->revoked_at === null) {
            return;
        }

        $this->revoked_at = null;
        $this->save();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'validity' => LicenseValidity::class,
            'license_key' => 'encrypted',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_validated_at' => 'datetime',
        ];
    }
}
