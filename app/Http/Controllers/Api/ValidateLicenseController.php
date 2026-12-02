<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ValidateLicenseController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:128'],
            'installation_id' => ['required', 'uuid'],
        ]);

        $license = License::authenticateKey($validated['license_key'], $validated['installation_id']);

        if ($license === null) {
            return response()->json([
                'valid' => false,
                'message' => 'License key is invalid or inactive.',
            ], 401);
        }

        return response()->json([
            'valid' => true,
            'license' => [
                'id' => $license->getKey(),
                'customer' => [
                    'id' => $license->customer->getKey(),
                    'name' => $license->customer->name,
                ],
                'validity' => $license->validity->value,
                'validity_label' => $license->validity->label(),
                'status' => $license->status(),
                'starts_at' => $license->starts_at?->toIso8601String(),
                'expires_at' => $license->expires_at?->toIso8601String(),
                'last_validated_at' => $license->last_validated_at?->toIso8601String(),
            ],
        ]);
    }
}
