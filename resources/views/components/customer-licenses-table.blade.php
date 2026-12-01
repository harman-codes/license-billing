<?php

use App\Enums\LicenseValidity;
use App\Models\Customer;
use App\Models\License;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\TableComponent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

new class extends TableComponent
{
    public string $customerId;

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
                        $user = User::query()->findOrFail(Auth::guard('web')->id());
                        $license = License::issue(
                            $customer,
                            LicenseValidity::from($data['validity']),
                            $user,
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
                Action::make('edit')
                    ->label('Edit license')
                    ->modalHeading('Edit license')
                    ->fillForm(fn (License $record): array => [
                        'validity' => $record->validity->value,
                        'status' => $record->status(),
                        'starts_at' => $record->starts_at,
                        'expires_at' => $record->expires_at,
                    ])
                    ->schema([
                        Select::make('validity')
                            ->options($validities)
                            ->required(),
                        Select::make('status')
                            ->options([
                                'pending' => 'Pending',
                                'active' => 'Active',
                                'expired' => 'Expired',
                                'revoked' => 'Revoked',
                            ])
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if ($state === 'pending') {
                                    $set('starts_at', null);
                                    $set('expires_at', null);
                                }
                            }),
                        DateTimePicker::make('starts_at')
                            ->seconds(false)
                            ->required(fn (Get $get): bool => in_array($get('status'), ['active', 'expired'], true)),
                        DateTimePicker::make('expires_at')
                            ->seconds(false)
                            ->required(fn (Get $get): bool => in_array($get('status'), ['active', 'expired'], true))
                            ->rules(fn (Get $get): array => match ($get('status')) {
                                'active' => ['after:now', 'after:starts_at'],
                                'expired' => ['after:starts_at'],
                                default => [],
                            }),
                    ])
                    ->action(function (array $data, License $record): void {
                        $record->validity = LicenseValidity::from($data['validity']);
                        $record->starts_at = $data['status'] === 'pending' ? null : ($data['starts_at'] ?? null);
                        $record->expires_at = $data['status'] === 'pending' ? null : ($data['expires_at'] ?? null);
                        $record->revoked_at = $data['status'] === 'revoked'
                            ? ($record->revoked_at ?? now())
                            : null;
                        $record->save();
                    }),
                Action::make('revoke')
                    ->label('Revoke license')
                    ->color('danger')
                    ->modalHeading('Revoke license')
                    ->modalDescription('Are you sure you want to revoke this license?')
                    ->modalSubmitActionLabel('Revoke license')
                    ->requiresConfirmation()
                    ->visible(fn (License $record): bool => $record->revoked_at === null)
                    ->action(fn (License $record) => $record->revoke()),
                Action::make('reactivate')
                    ->label('Reactivate license')
                    ->color('success')
                    ->modalHeading('Reactivate license')
                    ->modalDescription('Are you sure you want to reactivate this license?')
                    ->modalSubmitActionLabel('Reactivate license')
                    ->requiresConfirmation()
                    ->visible(fn (License $record): bool => $record->revoked_at !== null)
                    ->action(fn (License $record) => $record->reactivate()),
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
};
?>

<div>
    {{ $this->table }}
</div>