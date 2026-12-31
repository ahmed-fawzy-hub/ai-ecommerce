@php
    $money = fn ($value) => '$' . number_format((float) $value, 2);
    $backUrl = $forAdmin
        ? \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $order])
        : route('orders.show', $order);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e5e7eb; font-family: Arial, Helvetica, sans-serif; color: #1f2937; font-size: 13px; }
        .toolbar { max-width: 210mm; margin: 20px auto 0; display: flex; justify-content: space-between; gap: 10px; }
        .toolbar a, .toolbar button { font: inherit; font-size: 14px; padding: 10px 18px; border-radius: 6px; cursor: pointer; text-decoration: none; }
        .toolbar a { background: #fff; color: #075985; border: 1px solid #cbd5e1; }
        .toolbar button { background: #075985; color: #fff; border: 0; }
        .page { width: 210mm; min-height: 297mm; margin: 16px auto 40px; background: #fff; padding: 16mm 15mm; box-shadow: 0 4px 20px rgba(0,0,0,.08); position: relative; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #075985; padding-bottom: 16px; margin-bottom: 20px; }
        .store-name { font-size: 22px; font-weight: bold; color: #075985; margin: 0 0 6px; }
        .muted { color: #6b7280; }
        .title { text-align: right; }
        .title h1 { margin: 0; font-size: 28px; letter-spacing: 2px; color: #111827; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: bold; text-transform: uppercase; margin-top: 6px; }
        .badge-paid { background: #dcfce7; color: #166534; }
        .badge-pending { background: #fef9c3; color: #854d0e; }
        .badge-other { background: #fee2e2; color: #991b1b; }
        .grid { display: flex; gap: 24px; margin-bottom: 22px; }
        .grid > div { flex: 1; }
        .label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #6b7280; margin: 0 0 6px; font-weight: bold; }
        .meta td { padding: 2px 0; }
        .meta td:first-child { color: #6b7280; padding-right: 12px; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.items th { background: #f1f5f9; text-align: left; padding: 9px 8px; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; border-bottom: 1px solid #cbd5e1; }
        table.items td { padding: 9px 8px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        .right { text-align: right; }
        .center { text-align: center; }
        .totals { width: 280px; margin-left: auto; border-collapse: collapse; }
        .totals td { padding: 6px 8px; }
        .totals .grand td { border-top: 2px solid #075985; font-size: 16px; font-weight: bold; color: #075985; padding-top: 10px; }
        .discount { color: #15803d; }
        .notes { margin-top: 24px; padding: 12px; background: #f8fafc; border-left: 3px solid #075985; }
        .foot { position: absolute; left: 15mm; right: 15mm; bottom: 12mm; text-align: center; color: #6b7280; font-size: 11px; border-top: 1px solid #e5e7eb; padding-top: 10px; }
        .stamp { position: absolute; top: 120mm; left: 0; right: 0; text-align: center; font-size: 90px; font-weight: bold; color: rgba(220, 38, 38, .12); transform: rotate(-20deg); pointer-events: none; }
        @page { size: A4; margin: 0; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .page { margin: 0; box-shadow: none; width: auto; min-height: 297mm; }
        }
        @media screen and (max-width: 820px) {
            .page { width: auto; min-height: 0; margin: 12px; padding: 20px; }
            .foot { position: static; margin-top: 30px; }
            .grid, .head { flex-direction: column; }
            .title { text-align: left; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ $backUrl }}">&larr; Back to order</a>
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>

    <div class="page">
        @if ($order->order_status === 'cancelled')
            <div class="stamp">CANCELLED</div>
        @endif

        <div class="head">
            <div>
                <p class="store-name">{{ $store['name'] }}</p>
                <div class="muted">{{ $store['address'] }}</div>
                <div class="muted">{{ $store['email'] }} · {{ $store['phone'] }}</div>
            </div>
            <div class="title">
                <h1>INVOICE</h1>
                <div><strong>#{{ $order->order_number }}</strong></div>
                @php
                    $badge = match ($order->payment_status) {
                        'paid' => 'badge-paid',
                        'pending' => 'badge-pending',
                        default => 'badge-other',
                    };
                @endphp
                <span class="badge {{ $badge }}">{{ $order->paymentStatusLabel() }}</span>
            </div>
        </div>

        <div class="grid">
            <div>
                <p class="label">Bill &amp; ship to</p>
                <strong>{{ $order->shipping_name }}</strong><br>
                {{ $order->shipping_address_line }}<br>
                {{ collect([$order->shipping_city, $order->shipping_state, $order->shipping_postal_code])->filter()->implode(', ') }}<br>
                {{ $order->shipping_country }}<br>
                <span class="muted">{{ $order->shipping_phone }} · {{ $order->shipping_email }}</span>
            </div>
            <div>
                <p class="label">Details</p>
                <table class="meta">
                    <tr><td>Invoice date</td><td>{{ $order->created_at->format('M j, Y') }}</td></tr>
                    <tr><td>Order status</td><td>{{ $order->statusLabel() }}</td></tr>
                    <tr><td>Payment</td><td>{{ $order->paymentMethodLabel() }}</td></tr>
                    <tr><td>Shipping</td><td>{{ $order->shippingMethodLabel() }}</td></tr>
                    @if ($order->shipment)
                        <tr><td>Courier</td><td>{{ $order->shipment->courier_name }}</td></tr>
                        <tr><td>Tracking #</td><td>{{ $order->shipment->tracking_number }}</td></tr>
                    @endif
                </table>
            </div>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th style="width: 36px;">#</th>
                    <th>Product</th>
                    <th>SKU</th>
                    <th class="right">Price</th>
                    <th class="center">Qty</th>
                    <th class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $item->product_name }}</strong>
                            @if ($item->size || $item->color)
                                <div class="muted">
                                    {{ collect([$item->size ? 'Size: ' . $item->size : null, $item->color ? 'Color: ' . $item->color : null])->filter()->implode(' · ') }}
                                </div>
                            @endif
                        </td>
                        <td class="muted">{{ $item->sku ?: '-' }}</td>
                        <td class="right">{{ $money($item->price) }}</td>
                        <td class="center">{{ $item->quantity }}</td>
                        <td class="right">{{ $money($item->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr><td>Subtotal</td><td class="right">{{ $money($order->subtotal) }}</td></tr>
            @if ((float) $order->discount > 0)
                <tr class="discount"><td>Discount ({{ $order->coupon_code }})</td><td class="right">-{{ $money($order->discount) }}</td></tr>
            @endif
            <tr><td>Shipping</td><td class="right">{{ (float) $order->shipping_cost > 0 ? $money($order->shipping_cost) : 'Free' }}</td></tr>
            <tr class="grand"><td>Total</td><td class="right">{{ $money($order->grand_total) }}</td></tr>
            @if ($order->payment_method === 'cod' && $order->payment_status === 'pending')
                <tr><td colspan="2" class="right muted">Amount due on delivery</td></tr>
            @endif
        </table>

        @if ($order->notes)
            <div class="notes"><strong>Order notes:</strong> {{ $order->notes }}</div>
        @endif

        <div class="foot">
            Thank you for shopping with {{ $store['name'] }}. Questions about this invoice? Contact {{ $store['email'] }}.
        </div>
    </div>
</body>
</html>
