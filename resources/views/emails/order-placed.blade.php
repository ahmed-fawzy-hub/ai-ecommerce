@php
    $appName = config('app.name');
    $brandName = ($appName && $appName !== 'Laravel') ? $appName : 'AI Powered E-commerce';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#374151;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;">
                    <tr>
                        <td style="background:#075985;color:#ffffff;padding:24px;text-align:center;">
                            <h1 style="margin:0;font-size:22px;">{{ $brandName }}</h1>
                            <p style="margin:8px 0 0;font-size:14px;">Thank you for your order!</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 12px;">Hi {{ $order->shipping_name }},</p>
                            <p style="margin:0 0 20px;">We received your order <strong>{{ $order->order_number }}</strong> placed on {{ $order->created_at->format('F j, Y') }}. We will let you know when it ships.</p>

                            <table role="presentation" width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                                <tr style="background:#f9fafb;">
                                    <th align="left" style="border-bottom:1px solid #e5e7eb;">Product</th>
                                    <th align="center" style="border-bottom:1px solid #e5e7eb;">Qty</th>
                                    <th align="right" style="border-bottom:1px solid #e5e7eb;">Total</th>
                                </tr>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td style="border-bottom:1px solid #f3f4f6;">{{ $item->product_name }}@if ($item->size) ({{ $item->size }})@endif</td>
                                        <td align="center" style="border-bottom:1px solid #f3f4f6;">{{ $item->quantity }}</td>
                                        <td align="right" style="border-bottom:1px solid #f3f4f6;">${{ number_format($item->total, 2) }}</td>
                                    </tr>
                                @endforeach
                                <tr><td colspan="2" align="right">Subtotal</td><td align="right">${{ number_format($order->subtotal, 2) }}</td></tr>
                                @if ((float) $order->discount > 0)
                                    <tr><td colspan="2" align="right" style="color:#15803d;">Discount ({{ $order->coupon_code }})</td><td align="right" style="color:#15803d;">-${{ number_format($order->discount, 2) }}</td></tr>
                                @endif
                                <tr><td colspan="2" align="right">Shipping ({{ $order->shippingMethodLabel() }})</td><td align="right">{{ (float) $order->shipping_cost > 0 ? '$' . number_format($order->shipping_cost, 2) : 'Free' }}</td></tr>
                                <tr><td colspan="2" align="right"><strong>Total</strong></td><td align="right"><strong>${{ number_format($order->grand_total, 2) }}</strong></td></tr>
                            </table>

                            <h3 style="margin:24px 0 8px;font-size:16px;">Delivery address</h3>
                            <p style="margin:0;font-size:14px;line-height:1.6;">
                                {{ $order->shipping_name }}<br>
                                {{ $order->shippingAddressOneLine() }}<br>
                                {{ $order->shipping_phone }}
                            </p>

                            <p style="margin:24px 0 0;font-size:14px;">Payment method: <strong>{{ $order->paymentMethodLabel() }}</strong></p>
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
