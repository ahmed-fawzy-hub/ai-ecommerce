<?php

namespace Tests\Feature;

use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    protected function addToCart(float $price, int $quantity = 1): Product
    {
        $category = Category::firstOrCreate(['slug' => 'general'], ['name' => 'General', 'status' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Item ' . uniqid(),
            'slug' => 'item-' . uniqid(),
            'price' => $price,
            'sku' => 'SKU-' . uniqid(),
            'stock' => 20,
            'status' => true,
        ]);

        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => $quantity])->assertOk();

        return $product;
    }

    protected function coupon(array $overrides = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'SAVE10',
            'type' => 'percentage',
            'value' => 10,
            'status' => true,
        ], $overrides));
    }

    public function test_discount_calculation_respects_type_cap_and_subtotal(): void
    {
        $this->assertSame(15.0, $this->coupon()->calculateDiscount(150));
        $this->assertSame(20.0, $this->coupon(['code' => 'CAP', 'value' => 50, 'max_discount' => 20])->calculateDiscount(100));
        $this->assertSame(30.0, $this->coupon(['code' => 'FIX', 'type' => 'fixed', 'value' => 50])->calculateDiscount(30));
    }

    public function test_code_is_case_insensitive_and_totals_include_discount(): void
    {
        $this->coupon();
        $this->addToCart(100, 2);

        $this->postJson(route('cart.coupon.apply'), ['code' => ' save10 '])
            ->assertOk()
            ->assertJson([
                'status' => true,
                'subtotal' => 200,
                'discount' => 20,
                'total' => 180,
                'coupon' => ['code' => 'SAVE10', 'label' => '10% off'],
            ]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Discount')
            ->assertSee('-$20.00')
            ->assertSee('$180.00');
    }

    public function test_invalid_coupons_are_rejected_with_reason(): void
    {
        $this->addToCart(50);
        $this->coupon(['code' => 'OFF', 'status' => false]);
        $this->coupon(['code' => 'OLD', 'expires_at' => now()->subDay()]);
        $this->coupon(['code' => 'SOON', 'starts_at' => now()->addDay()]);
        $this->coupon(['code' => 'USEDUP', 'usage_limit' => 5, 'used_count' => 5]);
        $this->coupon(['code' => 'BIG', 'min_cart_amount' => 100]);

        $cases = [
            'NOPE' => 'Invalid coupon code.',
            'OFF' => 'This coupon is not active.',
            'OLD' => 'This coupon has expired.',
            'SOON' => 'This coupon is not valid yet.',
            'USEDUP' => 'This coupon has reached its usage limit.',
            'BIG' => 'A minimum cart amount of $100.00 is required for this coupon.',
        ];

        foreach ($cases as $code => $message) {
            $this->postJson(route('cart.coupon.apply'), ['code' => $code])
                ->assertStatus(422)
                ->assertJson(['status' => false, 'message' => $message]);
        }

        $this->assertNull(session('coupon_code'));
    }

    public function test_coupon_cannot_be_applied_to_empty_cart(): void
    {
        $this->coupon();

        $this->postJson(route('cart.coupon.apply'), ['code' => 'SAVE10'])
            ->assertStatus(422)
            ->assertJson(['message' => 'Your cart is empty.']);
    }

    public function test_coupon_drops_off_when_cart_falls_below_minimum(): void
    {
        $this->coupon(['code' => 'BIG', 'type' => 'fixed', 'value' => 20, 'min_cart_amount' => 100]);
        $product = $this->addToCart(60, 2);

        $this->postJson(route('cart.coupon.apply'), ['code' => 'BIG'])->assertOk()->assertJson(['total' => 100]);

        $this->postJson(route('cart.update'), ['item_key' => "{$product->id}_0", 'quantity' => 1])
            ->assertOk()
            ->assertJson([
                'subtotal' => 60,
                'discount' => 0,
                'total' => 60,
                'coupon' => null,
            ])
            ->assertJsonPath('coupon_message', 'Coupon BIG was removed: A minimum cart amount of $100.00 is required for this coupon.');

        $this->assertNull(session('coupon_code'));
    }

    public function test_coupon_can_be_removed_and_is_cleared_with_cart(): void
    {
        $this->coupon();
        $this->addToCart(100);

        $this->postJson(route('cart.coupon.apply'), ['code' => 'SAVE10'])->assertOk();
        $this->deleteJson(route('cart.coupon.remove'))->assertOk()->assertJson(['discount' => 0, 'total' => 100, 'coupon' => null]);

        $this->postJson(route('cart.coupon.apply'), ['code' => 'SAVE10'])->assertOk();
        $this->deleteJson(route('cart.clear'))->assertOk()->assertJson(['cart_count' => 0, 'total' => 0]);
        $this->assertNull(session('coupon_code'));
    }

    public function test_coupon_survives_login(): void
    {
        $this->coupon();
        $this->addToCart(100);
        $this->postJson(route('cart.coupon.apply'), ['code' => 'SAVE10'])->assertOk();

        $user = User::factory()->create(['password' => 'secret123', 'status' => 1]);
        $this->postJson(route('login.store'), ['email' => $user->email, 'password' => 'secret123'])->assertOk();

        $this->get(route('cart.index'))->assertOk()->assertSee('SAVE10')->assertSee('$90.00');
    }

    public function test_admin_can_create_coupon_in_filament(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateCoupon::class)
            ->fillForm([
                'code' => 'summer25',
                'type' => 'percentage',
                'value' => 25,
                'status' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('coupons', ['code' => 'SUMMER25', 'type' => 'percentage', 'value' => 25]);

        Livewire::test(CreateCoupon::class)
            ->fillForm(['code' => 'bad', 'type' => 'percentage', 'value' => 150])
            ->call('create')
            ->assertHasFormErrors(['value']);
    }
}
