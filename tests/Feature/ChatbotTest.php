<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    protected Product $shoes;

    protected Product $mug;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openai.key' => 'test-key']);

        $category = Category::create(['name' => 'Footwear', 'slug' => 'footwear', 'status' => true]);
        $this->shoes = Product::create(['category_id' => $category->id, 'name' => 'Running Shoes', 'slug' => 'running-shoes', 'price' => 80, 'sale_price' => 60, 'sku' => 'RS-1', 'stock' => 4, 'status' => true]);
        $this->mug = Product::create(['category_id' => $category->id, 'name' => 'Coffee Mug', 'slug' => 'coffee-mug', 'price' => 12, 'sku' => 'CM-1', 'stock' => 0, 'status' => true]);
        Product::create(['category_id' => $category->id, 'name' => 'Hidden Shoes', 'slug' => 'hidden-shoes', 'price' => 10, 'sku' => 'HS-1', 'stock' => 3, 'status' => false]);
    }

    protected function fakeOpenAi(string $reply, array $ids): void
    {
        Http::fake(['api.openai.com/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['reply' => $reply, 'product_ids' => $ids])]]],
        ])]);
    }

    public function test_widget_is_on_store_pages(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('id="chatbot"', false)->assertSee('js/frontend/chatbot.js', false);
        $this->get(route('product.detail', 'running-shoes'))->assertOk()->assertSee('id="chatbot"', false);
    }

    public function test_reply_uses_real_products_and_only_known_ids(): void
    {
        $this->fakeOpenAi('Try our Running Shoes, now $60.', [$this->shoes->id, 99999]);

        $this->postJson(route('chatbot.message'), ['message' => 'Do you have running shoes?'])
            ->assertOk()
            ->assertJson(['status' => true, 'ai' => true, 'reply' => 'Try our Running Shoes, now $60.'])
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.name', 'Running Shoes')
            ->assertJsonPath('products.0.price', '$60.00')
            ->assertJsonPath('products.0.url', route('product.detail', 'running-shoes'));

        Http::assertSent(function (Request $request) {
            $system = $request['messages'][0]['content'];

            return $request->hasHeader('Authorization', 'Bearer test-key')
                && str_contains($system, 'Running Shoes | price $60.00 (was $80.00) | in stock')
                && ! str_contains($system, 'Hidden Shoes')
                && str_contains($system, 'Standard Delivery: $10.00 (free over $100.00)')
                && collect($request['messages'])->last()['content'] === 'Do you have running shoes?';
        });
    }

    public function test_conversation_is_remembered_and_can_be_reset(): void
    {
        $this->fakeOpenAi('Hello!', []);

        $this->postJson(route('chatbot.message'), ['message' => 'hi']);
        $this->postJson(route('chatbot.message'), ['message' => 'mug please']);

        Http::assertSent(fn (Request $r) => count($r['messages']) === 4 && $r['messages'][1]['content'] === 'hi');

        $this->getJson(route('chatbot.history'))->assertJsonCount(4, 'messages')->assertJsonPath('messages.1.content', 'Hello!');
        $this->deleteJson(route('chatbot.reset'))->assertOk();
        $this->getJson(route('chatbot.history'))->assertJsonCount(0, 'messages');
    }

    public function test_signed_in_customer_orders_are_given_to_the_assistant(): void
    {
        $user = User::factory()->create(['name' => 'Mona']);
        Order::create(['user_id' => $user->id, 'order_number' => 'ORD-TEST-1', 'order_status' => 'shipped', 'payment_method' => 'cod', 'payment_status' => 'pending',
            'subtotal' => 60, 'discount' => 0, 'shipping_cost' => 10, 'grand_total' => 70, 'shipping_method' => 'standard',
            'shipping_name' => 'Mona', 'shipping_phone' => '0100000000', 'shipping_email' => $user->email, 'shipping_address_line' => 'Street 1', 'shipping_city' => 'Cairo', 'shipping_country' => 'Egypt']);
        $this->fakeOpenAi('Your order ORD-TEST-1 has shipped.', []);

        $this->actingAs($user)->postJson(route('chatbot.message'), ['message' => 'Where is my order?'])->assertOk();

        Http::assertSent(fn (Request $r) => str_contains($r['messages'][0]['content'], '(Mona) is signed in')
            && str_contains($r['messages'][0]['content'], 'ORD-TEST-1: Shipped'));
    }

    public function test_falls_back_to_product_list_when_openai_fails_or_is_missing(): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['error' => 'down'], 500)]);

        $this->postJson(route('chatbot.message'), ['message' => 'coffee mug'])
            ->assertOk()
            ->assertJson(['ai' => false])
            ->assertJsonPath('products.0.name', 'Coffee Mug')
            ->assertJsonPath('products.0.in_stock', false);

        config(['services.openai.key' => null]);
        Http::fake();
        $this->postJson(route('chatbot.message'), ['message' => 'shoes'])->assertOk()->assertJson(['ai' => false]);
        Http::assertNothingSent();
    }

    public function test_message_is_validated_and_rate_limited(): void
    {
        $this->fakeOpenAi('ok', []);

        $this->postJson(route('chatbot.message'), ['message' => ''])->assertStatus(422);
        $this->postJson(route('chatbot.message'), ['message' => str_repeat('a', 501)])->assertStatus(422);

        for ($i = 0; $i < 13; $i++) {
            $this->postJson(route('chatbot.message'), ['message' => 'hi'])->assertOk();
        }
        $this->postJson(route('chatbot.message'), ['message' => 'hi'])->assertStatus(429);
    }
}
