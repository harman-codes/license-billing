<?php

namespace App\Filament\Customer\Resources\Licenses\Pages;

use App\Filament\Customer\Resources\Licenses\LicenseResource;
use Filament\Resources\Pages\ListRecords;

class ListLicenses extends ListRecords
{
    protected static string $resource = LicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}