<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('items'))
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order #')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('shipping_name')
                    ->label('Customer')
                    ->description(fn (Order $record) => $record->shipping_email)
                    ->searchable(['shipping_name', 'shipping_email', 'shipping_phone']),
                TextColumn::make('items_count')
                    ->label('Items')
                    ->alignCenter(),
                TextColumn::make('grand_total')
                    ->label('Total')
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('payment_method')
                    ->label('Payment')
                    ->formatStateUsing(fn (string $state) => Order::PAYMENT_METHODS[$state] ?? strtoupper($state))
                    ->description(fn (Order $record) => $record->paymentStatusLabel()),
                TextColumn::make('order_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Order::STATUSES[$state] ?? ucfirst($state))
                    ->color(fn (string $state) => Order::statusColor($state)),
                TextColumn::make('coupon_code')
                    ->label('Coupon')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('shipping_city')
                    ->label('City')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Placed')
                    ->dateTime('M j, Y g:i A')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('order_status')
                    ->label('Status')
                    ->options(Order::STATUSES),
                SelectFilter::make('payment_status')
                    ->label('Payment status')
                    ->options(Order::PAYMENT_STATUSES),
                SelectFilter::make('payment_method')
                    ->label('Payment method')
                    ->options(Order::PAYMENT_METHODS),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('invoice')
                    ->label('Invoice')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (Order $record) => route('admin.orders.invoice', $record), shouldOpenInNewTab: true),
            ]);
    }
}
