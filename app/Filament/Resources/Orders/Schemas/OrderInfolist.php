<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Support\ImageUrl;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Grid::make(1)
                    ->columnSpan(2)
                    ->schema([
                        Section::make('Order')
                            ->columns(3)
                            ->schema([
                                TextEntry::make('order_number')->label('Order #')->weight('bold')->copyable(),
                                TextEntry::make('created_at')->label('Placed')->dateTime('M j, Y g:i A'),
                                TextEntry::make('order_status')
                                    ->label('Status')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state) => Order::STATUSES[$state] ?? $state)
                                    ->color(fn (string $state) => Order::statusColor($state)),
                                TextEntry::make('payment_method')
                                    ->label('Payment method')
                                    ->formatStateUsing(fn (string $state) => Order::PAYMENT_METHODS[$state] ?? strtoupper($state)),
                                TextEntry::make('payment_status')
                                    ->label('Payment status')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state) => Order::PAYMENT_STATUSES[$state] ?? $state)
                                    ->color(fn (string $state) => $state === 'paid' ? 'success' : ($state === 'pending' ? 'warning' : 'danger')),
                                TextEntry::make('payment_reference')
                                    ->label('Payment reference')
                                    ->placeholder('-')
                                    ->copyable()
                                    ->visible(fn (Order $record) => $record->payment_method !== 'cod'),
                                TextEntry::make('paid_at')
                                    ->label('Paid at')
                                    ->dateTime('M j, Y g:i A')
                                    ->placeholder('Not paid yet'),
                                TextEntry::make('shipping_method')
                                    ->label('Shipping method')
                                    ->formatStateUsing(fn (Order $record) => $record->shippingMethodLabel()),
                                TextEntry::make('notes')
                                    ->label('Customer notes')
                                    ->placeholder('None')
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Items')
                            ->schema([
                                RepeatableEntry::make('items')
                                    ->hiddenLabel()
                                    ->table([
                                        TableColumn::make('Image'),
                                        TableColumn::make('Product'),
                                        TableColumn::make('SKU'),
                                        TableColumn::make('Price'),
                                        TableColumn::make('Qty'),
                                        TableColumn::make('Total'),
                                    ])
                                    ->schema([
                                        ImageEntry::make('image')
                                            ->state(fn ($record) => ImageUrl::make($record->image))
                                            ->imageHeight(40),
                                        TextEntry::make('product_name')
                                            ->weight('bold')
                                            ->formatStateUsing(function (string $state, $record) {
                                                $details = collect([
                                                    $record->size ? "Size: {$record->size}" : null,
                                                    $record->color ? "Color: {$record->color}" : null,
                                                ])->filter()->implode(' · ');

                                                return $details ? "{$state} ({$details})" : $state;
                                            }),
                                        TextEntry::make('sku')->placeholder('-'),
                                        TextEntry::make('price')->money('USD'),
                                        TextEntry::make('quantity'),
                                        TextEntry::make('total')->money('USD')->weight('bold'),
                                    ]),
                            ]),

                        Section::make('Status History')
                            ->schema([
                                RepeatableEntry::make('statusHistories')
                                    ->hiddenLabel()
                                    ->placeholder('No status changes yet.')
                                    ->table([
                                        TableColumn::make('Status'),
                                        TableColumn::make('Comment'),
                                        TableColumn::make('By'),
                                        TableColumn::make('Date'),
                                    ])
                                    ->schema([
                                        TextEntry::make('status')
                                            ->badge()
                                            ->formatStateUsing(fn (OrderStatusHistory $record) => $record->statusLabel())
                                            ->color(fn (string $state) => Order::statusColor($state)),
                                        TextEntry::make('comment')->placeholder('-'),
                                        TextEntry::make('changedBy.name')->placeholder('Customer / System'),
                                        TextEntry::make('created_at')->dateTime('M j, Y g:i A'),
                                    ]),
                            ]),
                    ]),

                Grid::make(1)
                    ->columnSpan(1)
                    ->schema([
                        Section::make('Summary')
                            ->schema([
                                TextEntry::make('subtotal')->money('USD')->inlineLabel(),
                                TextEntry::make('discount')
                                    ->money('USD')
                                    ->inlineLabel()
                                    ->label(fn (Order $record) => $record->coupon_code ? "Discount ({$record->coupon_code})" : 'Discount')
                                    ->color('success'),
                                TextEntry::make('shipping_cost')->label('Shipping')->money('USD')->inlineLabel(),
                                TextEntry::make('grand_total')->label('Total')->money('USD')->inlineLabel()->weight('bold')->size('lg'),
                            ]),

                        Section::make('Customer')
                            ->schema([
                                TextEntry::make('shipping_name')->label('Name'),
                                TextEntry::make('shipping_email')->label('Email')->copyable(),
                                TextEntry::make('shipping_phone')->label('Phone')->copyable(),
                            ]),

                        Section::make('Delivery Address')
                            ->schema([
                                TextEntry::make('shipping_address')
                                    ->hiddenLabel()
                                    ->state(fn (Order $record) => $record->shippingAddressOneLine()),
                            ]),

                        Section::make('Shipment')
                            ->schema([
                                TextEntry::make('shipment.courier_name')->label('Courier')->placeholder('Not shipped yet'),
                                TextEntry::make('shipment.tracking_number')->label('Tracking #')->placeholder('-')->copyable(),
                                TextEntry::make('shipment.tracking_url')
                                    ->label('Tracking link')
                                    ->placeholder('-')
                                    ->url(fn (Order $record) => $record->shipment?->tracking_url, shouldOpenInNewTab: true)
                                    ->limit(40),
                                TextEntry::make('shipment.shipped_at')->label('Shipped')->dateTime('M j, Y g:i A')->placeholder('-'),
                                TextEntry::make('shipment.delivered_at')->label('Delivered')->dateTime('M j, Y g:i A')->placeholder('-'),
                            ]),
                    ]),
            ]);
    }
}
