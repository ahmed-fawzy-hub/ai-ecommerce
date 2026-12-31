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
}
