<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\Admin\OrderStatusService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return 'Order ' . $this->getRecord()->order_number;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('updateStatus')
                ->label('Update Status')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('primary')
                ->visible(fn (Order $record) => $record->allowedNextStatuses() !== [])
                ->modalHeading(fn (Order $record) => 'Update order ' . $record->order_number)
                ->modalDescription(fn (Order $record) => 'Current status: ' . $record->statusLabel())
                ->schema([
                    Select::make('status')
                        ->label('New status')
                        ->options(fn (Order $record) => $record->allowedNextStatuses())
                        ->required()
                        ->live(),
                    TextInput::make('courier_name')
                        ->label('Courier')
                        ->maxLength(100)
                        ->required(fn (Get $get) => $get('status') === 'shipped')
                        ->visible(fn (Get $get) => $get('status') === 'shipped'),
                    TextInput::make('tracking_number')
                        ->label('Tracking number')
                        ->maxLength(100)
                        ->required(fn (Get $get) => $get('status') === 'shipped')
                        ->visible(fn (Get $get) => $get('status') === 'shipped'),
                    TextInput::make('tracking_url')
                        ->label('Tracking link')
                        ->url()
                        ->maxLength(255)
                        ->visible(fn (Get $get) => $get('status') === 'shipped'),
                    Textarea::make('comment')
                        ->label('Comment (optional)')
                        ->rows(3)
                        ->maxLength(1000)
                        ->helperText(fn (Get $get) => 'The customer sees this comment in their order history.'
                            . ($get('status') === 'cancelled' ? ' Cancelling puts the items back in stock and releases the coupon.' : '')),
                ])
                ->action(function (Order $record, array $data): void {
                    try {
                        $result = app(OrderStatusService::class)->changeStatus($record, $data['status'], $data, auth()->user());
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title('Status not changed')->body($e->getMessage())->danger()->send();

                        return;
                    }

                    Notification::make()
                        ->title('Order status updated to ' . Order::STATUSES[$data['status']])
                        ->body($result['email_sent'] ? 'The customer was emailed the tracking details.' : null)
                        ->success()
                        ->send();

                    if ($result['email_sent'] === false) {
                        Notification::make()
                            ->title('Shipping email could not be sent')
                            ->body('The order is marked as shipped. Check the mail settings, then use "Resend Shipping Email".')
                            ->warning()
                            ->persistent()
                            ->send();
                    }

                    $this->refreshFormData(['order_status', 'payment_status']);
                }),

            Action::make('printInvoice')
                ->label('Print Invoice')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->url(fn (Order $record) => route('admin.orders.invoice', $record), shouldOpenInNewTab: true),

            Action::make('resendShippingEmail')
                ->label('Resend Shipping Email')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->visible(fn (Order $record) => $record->shipment !== null && $record->order_status === 'shipped')
                ->requiresConfirmation()
                ->modalDescription(fn (Order $record) => 'Send the tracking details to ' . $record->shipping_email . ' again?')
                ->action(function (Order $record): void {
                    $sent = app(OrderStatusService::class)->sendShippedEmail($record);

                    $sent
                        ? Notification::make()->title('Shipping email sent')->success()->send()
                        : Notification::make()->title('Shipping email could not be sent')->body('Check the mail settings and the log.')->danger()->send();
                }),

            Action::make('editTracking')
                ->label('Edit Tracking')
                ->icon(Heroicon::OutlinedTruck)
                ->color('gray')
                ->visible(fn (Order $record) => $record->shipment !== null)
                ->fillForm(fn (Order $record) => $record->shipment->only(['courier_name', 'tracking_number', 'tracking_url']))
                ->schema([
                    TextInput::make('courier_name')->label('Courier')->required()->maxLength(100),
                    TextInput::make('tracking_number')->label('Tracking number')->required()->maxLength(100),
                    TextInput::make('tracking_url')->label('Tracking link')->url()->maxLength(255),
                ])
                ->action(function (Order $record, array $data): void {
                    app(OrderStatusService::class)->updateTracking($record, $data);

                    Notification::make()->title('Tracking details saved')->success()->send();
                }),
        ];
    }
}
