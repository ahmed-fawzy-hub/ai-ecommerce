<?php

namespace App\Services\Frontend;

use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Talks to the PayPal REST API (Orders v2) with Laravel's HTTP client.
 */
class PayPalService
{
    public function isConfigured(): bool
    {
        return filled(config('paypal.client_id')) && filled(config('paypal.client_secret'));
    }

    public function currency(): string
    {
        return strtoupper((string) config('paypal.currency', 'USD'));
    }

    /**
     * The amount PayPal should charge for an order, in PayPal's currency, as "12.34".
     */
    public function amountFor(Order $order): string
    {
        return number_format((float) $order->grand_total * (float) config('paypal.exchange_rate', 1), 2, '.', '');
    }

    /**
     * Create a PayPal order for our order and return PayPal's order id.
     *
     * @throws RuntimeException when PayPal refuses
     */
    public function createOrder(Order $order): string
    {
        $response = $this->client()->post('/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $order->order_number,
                'custom_id' => $order->order_number,
                'description' => 'Order ' . $order->order_number,
                'amount' => [
                    'currency_code' => $this->currency(),
                    'value' => $this->amountFor($order),
                ],
            ]],
            'application_context' => [
                'brand_name' => config('shop.store.name'),
                'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'PAY_NOW',
            ],
        ]);

        if ($response->failed() || blank($response->json('id'))) {
            Log::error('PayPal create order failed', ['order' => $order->order_number, 'status' => $response->status(), 'body' => $response->json()]);

            throw new RuntimeException('Could not start the PayPal payment. Please try again.');
        }

        return (string) $response->json('id');
    }

    /**
     * Capture an approved PayPal order and check it really paid for our order:
     * status COMPLETED, same order number, same currency and same amount.
     *
     * @return array{capture_id: string, payer_email: string|null}
     *
     * @throws RuntimeException when the capture fails or does not match the order
     */
    public function captureOrder(Order $order): array
    {
        $response = $this->client()
            ->withHeaders(['PayPal-Request-Id' => 'capture-' . $order->order_number])
            ->post("/v2/checkout/orders/{$order->paypal_order_id}/capture", (object) []);

        if ($response->failed()) {
            Log::error('PayPal capture failed', ['order' => $order->order_number, 'status' => $response->status(), 'body' => $response->json()]);

            throw new RuntimeException('The PayPal payment could not be completed. You have not been charged.');
        }

        $unit = $response->json('purchase_units.0');
        $capture = $response->json('purchase_units.0.payments.captures.0');

        $problems = array_filter([
            $response->json('status') !== 'COMPLETED' ? 'order status ' . $response->json('status') : null,
            ($capture['status'] ?? null) !== 'COMPLETED' ? 'capture status ' . ($capture['status'] ?? 'missing') : null,
            ($unit['reference_id'] ?? null) !== $order->order_number ? 'reference mismatch' : null,
            ($capture['amount']['currency_code'] ?? null) !== $this->currency() ? 'currency mismatch' : null,
            ($capture['amount']['value'] ?? null) !== $this->amountFor($order) ? 'amount mismatch' : null,
        ]);

        if ($problems) {
            Log::error('PayPal capture did not match the order', ['order' => $order->order_number, 'problems' => $problems, 'body' => $response->json()]);

            throw new RuntimeException('The PayPal payment did not match this order. Please contact us.');
        }

        return [
            'capture_id' => (string) $capture['id'],
            'payer_email' => $response->json('payer.email_address'),
        ];
    }

    protected function client(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->withToken($this->accessToken())
            ->acceptJson()
            ->asJson()
            ->timeout(30);
    }

    /**
     * OAuth access token, cached until shortly before it expires.
     */
    protected function accessToken(): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('PayPal is not configured.');
        }

        $cacheKey = 'paypal_token_' . md5(config('paypal.mode') . config('paypal.client_id'));

        if ($token = Cache::get($cacheKey)) {
            return $token;
        }

        $response = Http::baseUrl($this->baseUrl())
            ->withBasicAuth(config('paypal.client_id'), config('paypal.client_secret'))
            ->asForm()
            ->acceptJson()
            ->timeout(30)
            ->post('/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if ($response->failed() || blank($response->json('access_token'))) {
            Log::error('PayPal token request failed', ['status' => $response->status(), 'body' => $response->json()]);

            throw new RuntimeException('Could not connect to PayPal. Please try again later.');
        }

        $token = (string) $response->json('access_token');
        Cache::put($cacheKey, $token, max(60, (int) $response->json('expires_in', 3600) - 120));

        return $token;
    }

    protected function baseUrl(): string
    {
        return config('paypal.mode') === 'live'
            ? config('paypal.base_url.live')
            : config('paypal.base_url.sandbox');
    }
}
