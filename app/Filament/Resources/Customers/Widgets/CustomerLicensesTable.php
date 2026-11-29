<?php

namespace App\Filament\Resources\Customers\Widgets;

use App\Enums\LicenseValidity;
use App\Models\Customer;
use App\Models\License;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class CustomerLicensesTable extends TableWidget
{
    public int $customerId;

    public function table(Table $table): Table
    {
        $validities = [];

        foreach (LicenseValidity::cases() as $validity) {
            $validities[$validity->value] = $validity->label();
        }

        return $table
            ->query(fn (): Builder => License::query()->where('customer_id', $this->customerId))
            ->headerActions([
                Action::make('createLicense')
                    ->label('Create license')
                    ->schema([
                        Select::make('validity')
                            ->options($validities)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $customer = Customer::query()->findOrFail($this->customerId);
                        $createdBy = User::query()->findOrFail(Auth::guard('web')->id());
                        $license = License::issue(
                            $customer,
                            LicenseValidity::from($data['validity']),
                            $createdBy,
                        );

                        Notification::make()
                            ->title('License key created')
                            ->body($license->license_key)
                            ->success()
                            ->persistent()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label('Revoke license')
                    ->color('danger')
                    ->modalHeading('Revoke license')
                    ->modalDescription('Are you sure you want to revoke this license?')
                    ->modalSubmitActionLabel('Revoke license')
                    ->requiresConfirmation()
                    ->visible(fn (License $record): bool => $record->revoked_at === null)
                    ->action(fn (License $record) => $record->revoke()),
            ])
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
            ])
            ->defaultSort('id', 'desc')
            ->paginated(false)
            ->emptyStateHeading('No licenses have been created for this customer.');
    }
}