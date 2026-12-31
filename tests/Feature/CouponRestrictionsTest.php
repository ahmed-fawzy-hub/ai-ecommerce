<?php

namespace Tests\Feature;

use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class CouponRestrictionsTest extends TestCase
{
    use RefreshDatabase;

    protected Category $shoes;

    protected Category $running;

    protected Category $bags;

    protected Brand $nike;

    protected Brand $puma;

    protected function setUp(): void
    {
        parent::setUp();
        $this->shoes = Category::create(['name' => 'Shoes', 'slug' => 'shoes', 'status' => true]);
        $this->running = Category::create(['name' => 'Running', 'slug' => 'running', 'parent_id' => $this->shoes->id, 'status' => true]);
        $this->bags = Category::create(['name' => 'Bags', 'slug' => 'bags', 'status' => true]);
        $this->nike = Brand::create(['name' => 'Nike', 'slug' => 'nike', 'status' => true]);
        $this->puma = Brand::create(['name' => 'Puma', 'slug' => 'puma', 'status' => true]);
    }

    protected function product(Category $category, Brand $brand, float $price): Product
    {
        return Product::create(['category_id' => $category->id, 'brand_id' => $brand->id, 'name' => 'P ' . uniqid(), 'slug' => 'p-' . uniqid(),
            'price' => $price, 'sku' => 'S-' . uniqid(), 'stock' => 10, 'status' => true]);
    }

    protected function add(Product $product, int $qty = 1): void
    {
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => $qty])->assertOk();
    }

    protected function coupon(array $attributes, array $categories = [], array $brands = []): Coupon
    {
        $coupon = Coupon::create($attributes + ['type' => 'percentage', 'value' => 10, 'status' => true]);
        $coupon->categories()->sync(array_map(fn ($c) => $c->id, $categories));
        $coupon->brands()->sync(array_map(fn ($b) => $b->id, $brands));

        return $coupon;
    }

    public function test_generated_codes_are_readable_and_unique(): void
    {
        $code = Coupon::generateCode('save 10%');
        $this->assertMatchesRegularExpression('/^SAVE10-[A-HJ-NP-Z2-9]{6}$/', $code);
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', Coupon::generateCode());

        $codes = collect(range(1, 50))->map(function () {
            $c = Coupon::generateCode();
            Coupon::create(['code' => $c, 'type' => 'fixed', 'value' => 1]);

            return $c;
        });
        $this->assertCount(50, $codes->unique());
    }

    public function test_admin_form_generates_code_and_saves_categories_and_brands(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $component = Livewire::test(CreateCoupon::class);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6}$/', $component->get('data.code'));

        $component->fillForm(['type' => 'percentage', 'value' => 15])
            ->callAction(TestAction::make('generateCode')->schemaComponent('code', schema: 'form'));
        $this->assertStringStartsWith('SAVE15-', $component->get('data.code'));

        $component->fillForm(['categories' => [$this->shoes->id], 'brands' => [$this->nike->id, $this->puma->id], 'status' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $coupon = Coupon::firstOrFail();
        $this->assertStringStartsWith('SAVE15-', $coupon->code);
        $this->assertSame([$this->shoes->id], $coupon->categories->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$this->nike->id, $this->puma->id], $coupon->brands->pluck('id')->all());
    }

    public function test_category_coupon_discounts_only_that_category_and_its_subcategories(): void
    {
        $this->coupon(['code' => 'SHOES10'], [$this->shoes]);
        $this->add($this->product($this->running, $this->nike, 50), 2); // $100 in a subcategory of Shoes
        $this->add($this->product($this->bags, $this->nike, 200));      // not covered

        $this->postJson(route('cart.coupon.apply'), ['code' => 'shoes10'])
            ->assertOk()
            ->assertJson(['subtotal' => 300, 'discount' => 10, 'total' => 290])
            ->assertJsonPath('coupon.label', '10% off on Shoes');
    }

    public function test_coupon_is_refused_when_no_product_matches(): void
    {
        $this->coupon(['code' => 'SHOES10'], [$this->shoes]);
        $this->add($this->product($this->bags, $this->nike, 200));

        $this->postJson(route('cart.coupon.apply'), ['code' => 'SHOES10'])
            ->assertStatus(422)
            ->assertJson(['message' => 'This coupon does not apply to the products in your cart. It is valid for: Shoes.']);
    }

    public function test_category_and_brand_together_must_both_match(): void
    {
        $this->coupon(['code' => 'NIKESHOES', 'type' => 'fixed', 'value' => 30], [$this->shoes], [$this->nike]);
        $this->add($this->product($this->shoes, $this->puma, 80));  // right category, wrong brand
        $this->add($this->product($this->bags, $this->nike, 80));   // right brand, wrong category
        $this->add($this->product($this->shoes, $this->nike, 20));  // both: the only eligible line

        // Fixed $30 off is capped at the $20 of eligible products.
        $this->postJson(route('cart.coupon.apply'), ['code' => 'NIKESHOES'])
            ->assertOk()
            ->assertJson(['subtotal' => 180, 'discount' => 20, 'total' => 160])
            ->assertJsonPath('coupon.label', '$30.00 off on Shoes / Nike');
    }

    public function test_minimum_amount_counts_only_eligible_products(): void
    {
        $this->coupon(['code' => 'BAGS20', 'value' => 20, 'min_cart_amount' => 100], [$this->bags]);
        $this->add($this->product($this->bags, $this->nike, 60));
        $this->add($this->product($this->shoes, $this->nike, 500));

        $this->postJson(route('cart.coupon.apply'), ['code' => 'BAGS20'])
            ->assertStatus(422)
            ->assertJson(['message' => 'This coupon needs at least $100.00 of Bags products in your cart.']);
    }

    public function test_coupon_drops_when_the_eligible_item_is_removed(): void
    {
        $this->coupon(['code' => 'SHOES10'], [$this->shoes]);
        $shoe = $this->product($this->shoes, $this->nike, 50);
        $this->add($shoe);
        $this->add($this->product($this->bags, $this->nike, 200));
        $this->postJson(route('cart.coupon.apply'), ['code' => 'SHOES10'])->assertOk();

        $this->deleteJson(route('cart.remove', $shoe->id . '_0'))
            ->assertOk()
            ->assertJson(['discount' => 0, 'coupon' => null])
            ->assertJsonPath('coupon_message', 'Coupon SHOES10 was removed: This coupon does not apply to the products in your cart. It is valid for: Shoes.');
    }

    public function test_checkout_order_uses_the_same_restricted_discount(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $coupon = $this->coupon(['code' => 'SHOES10'], [$this->shoes]);
        CartItem::create(['user_id' => $user->id, 'product_id' => $this->product($this->running, $this->nike, 50)->id, 'quantity' => 2]);
        CartItem::create(['user_id' => $user->id, 'product_id' => $this->product($this->bags, $this->nike, 200)->id, 'quantity' => 1]);

        $this->actingAs($user)->postJson(route('cart.coupon.apply'), ['code' => 'SHOES10'])->assertOk()->assertJson(['discount' => 10]);

        $this->actingAs($user)->post(route('checkout.store'), [
            'address_id' => 'new', 'name' => 'Sara', 'phone' => '0123456789', 'address_line' => '1 St', 'city' => 'Cairo', 'country' => 'Egypt',
            'save_address' => '0', 'shipping_method' => 'pickup', 'payment_method' => 'cod',
        ])->assertRedirect();

        $this->assertDatabaseHas('orders', ['coupon_id' => $coupon->id, 'subtotal' => 300, 'discount' => 10, 'grand_total' => 290]);
    }

    public function test_coupon_without_restrictions_still_covers_the_whole_cart(): void
    {
        $this->coupon(['code' => 'ALL10']);
        $this->add($this->product($this->bags, $this->nike, 200));

        $this->postJson(route('cart.coupon.apply'), ['code' => 'ALL10'])
            ->assertOk()
            ->assertJson(['discount' => 20])
            ->assertJsonPath('coupon.label', '10% off');
    }
}
