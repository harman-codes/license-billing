<?php

namespace App\Filament\Customer\Pages;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;

class ChangePassword extends Page
{
    public ?array $data = [];

    protected static ?string $title = 'Change password';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected string $view = 'filament.customer.pages.change-password';

    #[Unexposed]
    public function mount(): void
    {
        $this->form->fill();
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('current_password')
                    ->label('Current password')
                    ->password()
                    ->required()
                    ->autocomplete('current-password')
                    ->currentPassword(guard: Filament::getAuthGuard())
                    ->revealable(filament()->arePasswordsRevealable())
                    ->dehydrated(false),
                TextInput::make('password')
                    ->label('New password')
                    ->password()
                    ->required()
                    ->autocomplete('new-password')
                    ->revealable(filament()->arePasswordsRevealable())
                    ->same('password_confirmation'),
                TextInput::make('password_confirmation')
                    ->label('Confirm new password')
                    ->password()
                    ->required()
                    ->autocomplete('new-password')
                    ->revealable(filament()->arePasswordsRevealable())
                    ->dehydrated(false),
            ])
            ->statePath('data');
    }

    #[Exposed]
    public function save(): void
    {
        $data = $this->form->getState();
        $customer = Filament::auth()->user();

        $customer->update([
            'password' => $data['password'],
        ]);

        if (request()->hasSession()) {
            request()->session()->put([
                'password_hash_'.Filament::getAuthGuard() => $customer->getAuthPassword(),
            ]);
        }

        $this->form->fill();

        Notification::make()
            ->success()
            ->title('Password changed successfully.')
            ->send();
    }
}
