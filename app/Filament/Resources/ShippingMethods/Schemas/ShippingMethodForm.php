<?php

namespace App\Filament\Resources\ShippingMethods\Schemas;

use App\Support\Countries;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ShippingMethodForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Method')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(100)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation) {
                            if ($operation === 'create' && blank($get('code'))) {
                                $set('code', Str::slug((string) $state, '_'));
                            }
                        }),
                    TextInput::make('code')
                        ->required()
                        ->maxLength(50)
                        ->alphaDash()
                        ->unique(ignoreRecord: true)
                        ->disabledOn('edit')
                        ->helperText('Saved on orders. It cannot be changed later.'),
                    TextInput::make('description')
                        ->maxLength(255)
                        ->placeholder('e.g. 3-5 business days')
                        ->columnSpanFull(),
                ]),
            Section::make('Price rules')
                ->columns(3)
                ->schema([
                    TextInput::make('cost')
                        ->label('Shipping cost')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('$')
                        ->required()
                        ->default(0),
                    Repeater::make('rates')
                        ->label('Price by order amount (optional)')
                        ->helperText('Example: from $0 cost $8, from $50 cost $5, from $100 cost $0 (free). Each tier applies from its amount up to the next tier. Below the first tier the shipping cost above is used. Leave empty to always charge the shipping cost.')
                        ->schema([
                            TextInput::make('from')->label('Order from')->numeric()->minValue(0)->prefix('$')->required(),
                            TextInput::make('cost')->label('Shipping cost')->numeric()->minValue(0)->prefix('$')->required()->helperText('0 = free'),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->addActionLabel('Add tier')
                        ->reorderable(false)
                        ->collapsible(false)
                        ->columnSpanFull(),
                    TextInput::make('free_over')
                        ->label('Free when order reaches')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('$')
                        ->helperText('Leave empty if it is never free.'),
                    TextInput::make('min_order')
                        ->label('Only for orders from')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('$')
                        ->helperText('Leave empty for every order.'),
                    Select::make('countries')
                        ->label('Ships to these countries only')
                        ->multiple()
                        ->searchable()
                        ->options(Countries::options())
                        ->placeholder('All countries')
                        ->helperText('Leave empty to ship everywhere. Same list as the checkout country field.')
                        ->columnSpanFull(),
                ]),
            Section::make('Display')
                ->columns(3)
                ->schema([
                    Toggle::make('status')->label('Active')->default(true),
                    Toggle::make('is_default')->label('Selected by default at checkout'),
                    TextInput::make('position')->numeric()->default(0)->helperText('Lower numbers show first.'),
                ]),
        ]);
    }
}
