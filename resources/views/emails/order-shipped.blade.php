@php
    $appName = config('app.name');
    $brandName = ($appName && $appName !== 'Laravel') ? $appName : 'AI Powered E-commerce';
    $shipment = $order->shipment;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your order has shipped</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#374151;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;">
                    <tr>
                        <td style="background:#075985;color:#ffffff;padding:24px;text-align:center;">
                            <h1 style="margin:0;font-size:22px;">{{ $brandName }}</h1>
                            <p style="margin:8px 0 0;font-size:14px;">Your order is on its way!</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 12px;">Hi {{ $order->shipping_name }},</p>
                            <p style="margin:0 0 20px;">Good news: your order <strong>{{ $order->order_number }}</strong> has been shipped.</p>

                            <table role="presentation" width="100%" cellpadding="10" cellspacing="0" style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;font-size:14px;margin-bottom:20px;">
                                <tr><td style="width:40%;color:#6b7280;">Courier</td><td><strong>{{ $shipment->courier_name }}</strong></td></tr>
                                <tr><td style="color:#6b7280;">Tracking number</td><td><strong>{{ $shipment->tracking_number }}</strong></td></tr>
                                <tr><td style="color:#6b7280;">Shipped on</td><td>{{ $shipment->shipped_at?->format('F j, Y') }}</td></tr>
                            </table>

                            @if ($shipment->tracking_url)
                                <p style="text-align:center;margin:0 0 24px;">
                                    <a href="{{ $shipment->tracking_url }}" style="display:inline-block;background:#075985;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:6px;font-weight:bold;">Track Your Package</a>
                                </p>
                            @endif

                            <table role="presentation" width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                                <tr style="background:#f9fafb;">
                                    <th align="left" style="border-bottom:1px solid #e5e7eb;">Product</th>
                                    <th align="center" style="border-bottom:1px solid #e5e7eb;">Qty</th>
                                </tr>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td style="border-bottom:1px solid #f3f4f6;">{{ $item->product_name }}@if ($item->size) ({{ $item->size }})@endif</td>
                                        <td align="center" style="border-bottom:1px solid #f3f4f6;">{{ $item->quantity }}</td>
                                    </tr>
                                @endforeach
                            </table>

                            <h3 style="margin:24px 0 8px;font-size:16px;">Shipping to</h3>
                            <p style="margin:0;font-size:14px;line-height:1.6;">
                                {{ $order->shipping_name }}<br>
                                {{ $order->shippingAddressOneLine() }}<br>
                                {{ $order->shipping_phone }}
                            </p>

                            @if ($order->payment_method === 'cod')
                                <p style="margin:20px 0 0;font-size:14px;">Please have <strong>${{ number_format($order->grand_total, 2) }}</strong> ready to pay on delivery.</p>
                            @endif

                            <table role="presentation" width="100%" cellpadding="14" cellspacing="0" style="margin-top:24px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;font-size:14px;">
                                <tr>
                                    <td>
                                        <strong>Your invoice</strong><br>
                                        <span style="color:#6b7280;">View, print or save your invoice as PDF (you will be asked to sign in).</span><br>
                                        <a href="{{ route('orders.invoice', $order) }}" style="display:inline-block;margin-top:10px;color:#075985;font-weight:bold;">Download Invoice &rarr;</a>
                                    </td>
                                </tr>
                            </table>

                            <p style="text-align:center;margin:28px 0 0;">
                                <a href="{{ route('orders.show', $order) }}" style="color:#075985;font-weight:bold;">View your order</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f9fafb;padding:16px;text-align:center;font-size:12px;color:#6b7280;">
                            &copy; {{ date('Y') }} {{ $brandName }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
