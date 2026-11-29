<?php

namespace App\Filament\Resources\Licenses\Tables;

use App\Models\License;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LicensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('customer.name')
                    ->label('Customer')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('license_key')
                    ->label('License key')
                    ->copyable()
                    ->copyMessage('License key copied'),
                TextColumn::make('validity')
                    ->state(fn (License $record): string => $record->validity->label())
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->dateTime()
                    ->placeholder('Not activated')
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->dateTime()
                    ->placeholder('Not activated')
                    ->sortable(),
                TextColumn::make('status')
                    ->state(fn (License $record): string => ucfirst($record->status()))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Active' => 'success',
                        'Pending' => 'warning',
                        default => 'danger',
                    }),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label('Revoke')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (License $record): bool => $record->revoked_at === null)
                    ->action(function (License $record): void {
                        $record->forceFill(['revoked_at' => now()])->save();
                    }),
            ]);
    }
}