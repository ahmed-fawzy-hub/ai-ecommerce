<?php

namespace Tests\Feature;

use App\Filament\Resources\ShippingMethods\Pages\CreateShippingMethod;
use App\Filament\Resources\ShippingMethods\Pages\EditShippingMethod;
use App\Filament\Resources\ShippingMethods\Pages\ListShippingMethods;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ShippingMethodsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->user = User::factory()->create(['phone' => '0100000000']);
    }

    protected function cartWorth(float $price, int $qty = 1): void
    {
        $category = Category::firstOrCreate(['slug' => 'general'], ['name' => 'General', 'status' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Lamp ' . uniqid(), 'slug' => 'lamp-' . uniqid(), 'price' => $price, 'sku' => 'L-' . uniqid(), 'stock' => 20, 'status' => true]);
        CartItem::create(['user_id' => $this->user->id, 'product_id' => $product->id, 'quantity' => $qty]);
    }

    protected function order(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->user)->from(route('checkout.index'))->post(route('checkout.store'), array_merge([
            'address_id' => 'new', 'name' => 'Sara Ali', 'phone' => '0123456789', 'address_line' => '12 Nile St',
            'city' => 'Cairo', 'country' => 'Egypt', 'save_address' => '0', 'shipping_method' => 'standard', 'payment_method' => 'cod',
        ], $overrides));
    }

    public function test_methods_from_config_are_moved_to_the_database(): void
    {
        $this->assertSame(['standard', 'express', 'pickup'], ShippingMethod::active()->pluck('code')->all());
        $this->assertTrue(ShippingMethod::where('code', 'standard')->value('is_default'));
        $this->assertSame(100.0, ShippingMethod::where('code', 'standard')->first()->free_over);
    }

    public function test_admin_can_create_method_and_only_one_stays_default(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateShippingMethod::class)
            ->fillForm(['name' => 'Same Day Cairo'])
            ->assertSchemaStateSet(['code' => 'same_day_cairo'])
            ->fillForm(['cost' => 15, 'free_over' => 300, 'min_order' => 20, 'countries' => ['Egypt'], 'is_default' => true, 'status' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $method = ShippingMethod::where('code', 'same_day_cairo')->firstOrFail();
        $this->assertSame(['Egypt'], $method->countries);
        $this->assertSame(15.0, $method->cost);
        $this->assertSame(['same_day_cairo'], ShippingMethod::where('is_default', true)->pluck('code')->all());

        // Code is unique and cannot be edited.
        Livewire::test(CreateShippingMethod::class)->fillForm(['name' => 'X', 'code' => 'standard', 'cost' => 1])->call('create')->assertHasFormErrors(['code' => 'unique']);
        Livewire::test(EditShippingMethod::class, ['record' => $method->getRouteKey()])->assertFormFieldIsDisabled('code');
    }

    public function test_used_methods_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->cartWorth(40);
        $this->order(['shipping_method' => 'express'])->assertRedirect();

        Livewire::test(ListShippingMethods::class)
            ->assertActionHidden(TestAction::make('delete')->table(ShippingMethod::where('code', 'express')->first()))
            ->assertActionVisible(TestAction::make('delete')->table(ShippingMethod::where('code', 'pickup')->first()));
    }

    public function test_checkout_lists_active_methods_with_their_countries(): void
    {
        ShippingMethod::create(['name' => 'Gulf Express', 'code' => 'gulf', 'cost' => 30, 'countries' => ['Saudi Arabia', 'UAE'], 'status' => true, 'position' => 5]);
        ShippingMethod::create(['name' => 'Big Orders Freight', 'code' => 'freight', 'cost' => 50, 'min_order' => 500, 'status' => true, 'position' => 6]);
        ShippingMethod::where('code', 'express')->update(['status' => false]);
        $this->cartWorth(40);

        $html = $this->actingAs($this->user)->get(route('checkout.index'))->assertOk()
            ->assertSee('Gulf Express')
            ->assertSee('Ships to: Saudi Arabia, UAE')
            ->assertSee('data-countries=\'["saudi arabia","uae"]\'', false)
            ->assertDontSee('Express Delivery')
            ->assertSee('id="no-shipping-message"', false)
            ->getContent();

        // Below its minimum order the freight method is shown disabled (hidden).
        $this->assertMatchesRegularExpression('/value="freight"[^>]*disabled/', $html);
    }

    public function test_order_is_refused_when_method_does_not_ship_to_the_country(): void
    {
        ShippingMethod::create(['name' => 'Gulf Express', 'code' => 'gulf', 'cost' => 30, 'countries' => ['Saudi Arabia'], 'status' => true]);
        $this->cartWorth(40);

        $this->order(['shipping_method' => 'gulf', 'country' => 'Egypt'])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error', 'The chosen shipping method is not available for this address or order amount. Please choose another one.');
        $this->assertDatabaseCount('orders', 0);

        $this->order(['shipping_method' => 'gulf', 'country' => '  saudi   arabia '])->assertRedirect();
        $this->assertDatabaseHas('orders', ['shipping_method' => 'gulf', 'shipping_cost' => 30, 'grand_total' => 70]);
    }

    public function test_minimum_order_inactive_methods_and_free_shipping_are_enforced(): void
    {
        ShippingMethod::create(['name' => 'Freight', 'code' => 'freight', 'cost' => 50, 'min_order' => 500, 'status' => true]);
        ShippingMethod::where('code', 'express')->update(['status' => false]);
        $this->cartWorth(40);

        $this->order(['shipping_method' => 'freight'])->assertSessionHas('error');
        $this->order(['shipping_method' => 'express'])->assertSessionHasErrors('shipping_method');

        ShippingMethod::where('code', 'standard')->update(['cost' => 7.5, 'free_over' => 80]);
        $this->order()->assertRedirect();
        $this->assertDatabaseHas('orders', ['shipping_method' => 'standard', 'shipping_cost' => 7.5]);

        $this->cartWorth(45, 2); // $90 >= $80: free
        $this->order()->assertRedirect();
        $this->assertDatabaseHas('orders', ['shipping_method' => 'standard', 'shipping_cost' => 0, 'subtotal' => 90]);
    }

    public function test_order_and_cart_show_names_from_the_database(): void
    {
        $this->cartWorth(40);
        $this->order(['shipping_method' => 'express'])->assertRedirect();
        ShippingMethod::where('code', 'express')->update(['name' => 'Express (24h)']);

        $this->assertSame('Express (24h)', Order::first()->shippingMethodLabel());

        $this->cartWorth(40);
        ShippingMethod::create(['name' => 'Gulf Express', 'code' => 'gulf', 'cost' => 30, 'countries' => ['UAE'], 'status' => true]);
        $this->actingAs($this->user)->get(route('cart.index'))
            ->assertSee('Express (24h)')
            ->assertSee('Gulf Express')
            ->assertSee('Ships to: UAE');
    }

    public function test_tiers_pick_the_cost_by_order_amount(): void
    {
        $method = ShippingMethod::where('code', 'standard')->first();
        // Like the course: 0-499 -> 80, 500-999 -> 50, 1000+ -> free (entered out of order, with an empty row).
        $method->update(['cost' => 9, 'free_over' => null, 'rates' => [
            ['from' => 1000, 'cost' => 0], ['from' => 0, 'cost' => 80], ['from' => '', 'cost' => 5], ['from' => 500, 'cost' => 50],
        ]]);
        $method->refresh();

        $this->assertSame([['from' => 0.0, 'cost' => 80.0], ['from' => 500.0, 'cost' => 50.0], ['from' => 1000.0, 'cost' => 0.0]], $method->tiers());
        $this->assertSame(80.0, $method->costFor(0));
        $this->assertSame(80.0, $method->costFor(499.99));
        $this->assertSame(50.0, $method->costFor(500));
        $this->assertSame(50.0, $method->costFor(999.5));
        $this->assertSame(0.0, $method->costFor(1000));
        $this->assertSame(1000.0, $method->freeFrom());
        $this->assertSame('$0.00+: $80.00, $500.00+: $50.00, $1,000.00+: Free', $method->tiersSummary());

        // Below the first tier the base cost applies; "free over" still wins.
        $method->update(['rates' => [['from' => 50, 'cost' => 4]], 'free_over' => 200]);
        $this->assertSame(9.0, $method->fresh()->costFor(20));
        $this->assertSame(4.0, $method->fresh()->costFor(60));
        $this->assertSame(0.0, $method->fresh()->costFor(250));
        $this->assertSame(200.0, $method->fresh()->freeFrom());
    }

    public function test_order_cart_and_checkout_use_the_tier(): void
    {
        ShippingMethod::where('code', 'standard')->first()->update(['cost' => 9, 'free_over' => null, 'rates' => [
            ['from' => 0, 'cost' => 8], ['from' => 50, 'cost' => 5], ['from' => 120, 'cost' => 0],
        ]]);
        $this->cartWorth(60);

        $this->actingAs($this->user)->get(route('cart.index'))
            ->assertOk()
            ->assertSee('$0.00+: $8.00, $50.00+: $5.00, $120.00+: Free')
            ->assertSee('data-tiers="[{&quot;from&quot;:0,&quot;cost&quot;:8}', false)
            ->assertSee('data-free-threshold="120"', false);

        $this->actingAs($this->user)->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Free on orders over $120.00');

        $this->order()->assertRedirect();
        $this->assertSame(5.0, (float) Order::latest('id')->first()->shipping_cost);
    }

    public function test_admin_saves_tiers_from_the_form(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateShippingMethod::class)
            ->fillForm(['name' => 'Tiered', 'code' => 'tiered', 'cost' => 10, 'rates' => [
                ['from' => 100, 'cost' => 0], ['from' => 40, 'cost' => 6],
            ]])
            ->call('create')
            ->assertHasNoFormErrors();

        $method = ShippingMethod::where('code', 'tiered')->first();
        $this->assertSame([['from' => 40.0, 'cost' => 6.0], ['from' => 100.0, 'cost' => 0.0]], $method->tiers());

        Livewire::test(ListShippingMethods::class)->assertSee('Tiers: $40.00+: $6.00, $100.00+: Free');

        Livewire::test(CreateShippingMethod::class)
            ->fillForm(['name' => 'Bad', 'code' => 'bad', 'cost' => 1, 'rates' => [['from' => -5, 'cost' => 'x']]])
            ->call('create')
            ->assertHasFormErrors();
    }
}
