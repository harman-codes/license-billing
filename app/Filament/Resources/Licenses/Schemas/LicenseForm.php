<?php

namespace App\Filament\Resources\Licenses\Schemas;

use App\Enums\LicenseValidity;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class LicenseForm
{
    public static function configure(Schema $schema): Schema
    {
        $validities = [];

        foreach (LicenseValidity::cases() as $validity) {
            $validities[$validity->value] = $validity->label();
        }

        return $schema
            ->components([
                Select::make('customer_id')
                    ->label('Customer')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('validity')
                    ->options($validities)
                    ->required(),
            ]);
    }
}