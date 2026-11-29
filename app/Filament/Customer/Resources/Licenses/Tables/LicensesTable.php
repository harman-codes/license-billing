<?php

namespace App\Filament\Customer\Resources\Licenses\Tables;

use App\Models\License;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LicensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('license_key')
                    ->label('License key')
                    ->copyable()
                    ->copyMessage('License key copied'),
                TextColumn::make('validity')
                    ->state(fn (License $record): string => $record->validity->label()),
                TextColumn::make('status')
                    ->state(fn (License $record): string => ucfirst($record->status()))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Active' => 'success',
                        'Pending' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('starts_at')
                    ->dateTime()
                    ->placeholder('Not activated'),
                TextColumn::make('expires_at')
                    ->dateTime()
                    ->placeholder('Not activated'),
            ]);
    }
}