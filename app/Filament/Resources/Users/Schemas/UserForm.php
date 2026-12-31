<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->email()
                    ->required()->unique('users', 'email', ignoreRecord: true),
                TextInput::make('password')
                    ->password()
                    ->required(fn($record)=>!$record)
                    ->dehydrated(fn($state) => filled($state))
                    ->dehydrateStateUsing(fn($state) =>  Hash::make($state) ),
                TextInput::make('phone'),
                Toggle::make('status')
                    ->label('Active')
                    ->default(true)
                    ->disabled(fn ($record) => $record?->is(auth()->user()))
                    ->helperText(fn ($record) => $record?->is(auth()->user()) ? 'You cannot deactivate your own account.' : null),
                Toggle::make('is_admin')
                    ->label('Admin (can open this panel)')
                    ->default(false)
                    ->disabled(fn ($record) => $record?->is(auth()->user()))
                    ->helperText(fn ($record) => $record?->is(auth()->user()) ? 'You cannot remove your own admin access.' : null),
            ]);
    }
}
