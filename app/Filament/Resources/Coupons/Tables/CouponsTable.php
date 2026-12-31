<?php

namespace App\Filament\Resources\Coupons\Tables;

use App\Models\Coupon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['categories:id,name', 'brands:id,name']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('discount')
                    ->label('Discount')
                    ->state(fn (Coupon $record) => $record->label()),
                TextColumn::make('applies_to')
                    ->label('Applies to')
                    ->state(fn (Coupon $record) => $record->hasRestrictions() ? $record->restrictionLabel() : 'Whole cart')
                    ->color(fn (Coupon $record) => $record->hasRestrictions() ? 'warning' : 'gray')
                    ->badge()
                    ->wrap(),
                TextColumn::make('min_cart_amount')
                    ->label('Min cart')
                    ->money('USD')
                    ->placeholder('-'),
                TextColumn::make('used_count')
                    ->label('Used')
                    ->formatStateUsing(fn (Coupon $record) => $record->used_count . ' / ' . ($record->usage_limit ?? '∞')),
                TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never')
                    ->color(fn (Coupon $record) => $record->expires_at?->isPast() ? 'danger' : null),
                ToggleColumn::make('status')
                    ->label('Active'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options(['percentage' => 'Percentage', 'fixed' => 'Fixed amount']),
                TernaryFilter::make('status')
                    ->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
