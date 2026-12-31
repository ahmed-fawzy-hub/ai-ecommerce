<?php

namespace App\Filament\Resources\Coupons\Schemas;

use App\Models\Coupon;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Coupon')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->required()
                            ->maxLength(50)
                            ->alphaDash()
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state) => strtoupper(trim((string) $state)))
                            ->default(fn () => Coupon::generateCode())
                            ->suffixAction(
                                Action::make('generateCode')
                                    ->icon(Heroicon::OutlinedArrowPath)
                                    ->tooltip('Generate a new code')
                                    ->action(function (Get $get, Set $set) {
                                        $value = rtrim(rtrim((string) $get('value'), '0'), '.');
                                        $prefix = $value !== '' ? ($get('type') === 'fixed' ? 'OFF' : 'SAVE') . $value : '';
                                        $set('code', Coupon::generateCode($prefix));
                                    })
                            )
                            ->helperText('Customers type this at the cart. Saved in capital letters. Click the arrows to generate one.'),
                        TextInput::make('description')
                            ->maxLength(255),
                        Select::make('type')
                            ->options(['percentage' => 'Percentage (%)', 'fixed' => 'Fixed amount ($)'])
                            ->default('percentage')
                            ->required()
                            ->live(),
                        TextInput::make('value')
                            ->numeric()
                            ->required()
                            ->minValue(0.01)
                            ->maxValue(fn (Get $get) => $get('type') === 'percentage' ? 100 : null)
                            ->suffix(fn (Get $get) => $get('type') === 'percentage' ? '%' : '$'),
                        Toggle::make('status')
                            ->label('Active')
                            ->default(true),
                    ]),
                Section::make('Applies to')
                    ->description('Leave both empty for the whole cart. With categories and/or brands, only those products are discounted (subcategories included).')
                    ->columns(2)
                    ->schema([
                        Select::make('categories')
                            ->relationship('categories', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->placeholder('All categories'),
                        Select::make('brands')
                            ->relationship('brands', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->placeholder('All brands'),
                    ]),
                Section::make('Rules')
                    ->columns(2)
                    ->schema([
                        TextInput::make('min_cart_amount')
                            ->label('Minimum cart amount')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('$'),
                        TextInput::make('max_discount')
                            ->label('Maximum discount')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('$')
                            ->helperText('Cap for percentage coupons. Leave empty for no cap.')
                            ->visible(fn (Get $get) => $get('type') === 'percentage'),
                        TextInput::make('usage_limit')
                            ->label('Total usage limit')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->helperText('Leave empty for unlimited.'),
                        TextInput::make('usage_limit_per_user')
                            ->label('Uses per customer')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->helperText('Leave empty for unlimited.'),
                        TextInput::make('used_count')
                            ->label('Times used')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->default(0),
                        DateTimePicker::make('starts_at')
                            ->label('Starts at'),
                        DateTimePicker::make('expires_at')
                            ->label('Expires at')
                            ->after('starts_at'),
                    ]),
            ]);
    }
}
