<?php

namespace App\Filament\Resources\ShippingMethods\Tables;

use App\Models\Order;
use App\Models\ShippingMethod;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ShippingMethodsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->columns([
                TextColumn::make('name')->searchable()->weight('bold')->description(fn (ShippingMethod $record) => $record->description),
                TextColumn::make('code')->badge()->color('gray'),
                TextColumn::make('cost')->money('USD')->sortable()
                    ->description(fn (ShippingMethod $record) => $record->tiers() ? 'Tiers: ' . $record->tiersSummary() : null),
                TextColumn::make('free_over')->label('Free from')->money('USD')->placeholder('Never'),
                TextColumn::make('min_order')->label('Min order')->money('USD')->placeholder('-'),
                TextColumn::make('countries')->label('Countries')->badge()->placeholder('All countries'),
                IconColumn::make('is_default')->label('Default')->boolean(),
                ToggleColumn::make('status')->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (ShippingMethod $record) => Order::where('shipping_method', $record->code)->exists())
                    ->tooltip('Methods used by orders cannot be deleted; turn them off instead.'),
            ]);
    }
}
