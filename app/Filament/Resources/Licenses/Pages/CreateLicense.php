<?php

namespace App\Filament\Resources\Licenses\Pages;

use App\Enums\LicenseValidity;
use App\Filament\Resources\Licenses\LicenseResource;
use App\Models\Customer;
use App\Models\License;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateLicense extends CreateRecord
{
    protected static string $resource = LicenseResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $customer = Customer::query()->findOrFail($data['customer_id']);
        $createdBy = User::query()->findOrFail(Auth::guard('web')->id());

        return License::issue(
            $customer,
            LicenseValidity::from($data['validity']),
            $createdBy,
        );
    }
}