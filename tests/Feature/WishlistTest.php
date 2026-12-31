<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->category = Category::create(['name' => 'General', 'slug' => 'general', 'status' => true]);
    }

    protected function product(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $this->category->id,
            'name' => 'Item ' . uniqid(),
            'slug' => 'item-' . uniqid(),
            'price' => 40,
            'sku' => 'SKU-' . uniqid(),
            'stock' => 5,
            'status' => true,
        ], $overrides));
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('wishlist.index'))->assertRedirect(route('login'));
        $this->postJson(route('wishlist.toggle'), ['product_id' => $this->product()->id])->assertUnauthorized();
    }

    public function test_toggle_adds_then_removes(): void
    {
        $product = $this->product();

        $this->actingAs($this->user)
            ->postJson(route('wishlist.toggle'), ['product_id' => $product->id])
            ->assertOk()
            ->assertJson(['status' => true, 'in_wishlist' => true, 'count' => 1, 'message' => 'Added to your wishlist.']);
        $this->assertDatabaseHas('wishlists', ['user_id' => $this->user->id, 'product_id' => $product->id]);

        $this->actingAs($this->user)
            ->postJson(route('wishlist.toggle'), ['product_id' => $product->id])
            ->assertOk()
            ->assertJson(['in_wishlist' => false, 'count' => 0, 'message' => 'Removed from your wishlist.']);
        $this->assertDatabaseCount('wishlists', 0);
    }

    public function test_inactive_or_missing_product_cannot_be_added(): void
    {
        $hidden = $this->product(['status' => false]);

        $this->actingAs($this->user)
            ->postJson(route('wishlist.toggle'), ['product_id' => $hidden->id])
            ->assertStatus(422)
            ->assertJson(['message' => 'This product is not available.']);

        $this->actingAs($this->user)->postJson(route('wishlist.toggle'), ['product_id' => 99999])->assertStatus(422);
        $this->assertDatabaseCount('wishlists', 0);
    }

    public function test_wishlist_page_lists_only_own_active_products(): void
    {
        $lamp = $this->product(['name' => 'Desk Lamp']);
        $mug = $this->product(['name' => 'Coffee Mug']);
        $gone = $this->product(['name' => 'Retired Item']);
        $other = $this->product(['name' => 'Someone Elses']);

        foreach ([$lamp, $mug, $gone] as $product) {
            Wishlist::create(['user_id' => $this->user->id, 'product_id' => $product->id]);
        }
        Wishlist::create(['user_id' => User::factory()->create()->id, 'product_id' => $other->id]);
        $gone->update(['status' => false]);

        $this->actingAs($this->user)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSeeInOrder(['Coffee Mug', 'Desk Lamp']) // newest saved first
            ->assertDontSee('Retired Item')
            ->assertDontSee('Someone Elses')
            ->assertSee(route('wishlist.destroy', $lamp->id), false)
            ->assertSee('aria-pressed="true"', false);
    }

    public function test_empty_wishlist_page(): void
    {
        $this->actingAs($this->user)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee('Your wishlist is empty')
            ->assertDontSee('id="wishlist-grid"', false);
    }

    public function test_remove_button_deletes_only_own_entry(): void
    {
        $product = $this->product();
        Wishlist::create(['user_id' => $this->user->id, 'product_id' => $product->id]);
        $otherUser = User::factory()->create();
        Wishlist::create(['user_id' => $otherUser->id, 'product_id' => $product->id]);

        $this->actingAs($this->user)
            ->deleteJson(route('wishlist.destroy', $product->id))
            ->assertOk()
            ->assertJson(['count' => 0]);

        $this->assertDatabaseMissing('wishlists', ['user_id' => $this->user->id]);
        $this->assertDatabaseHas('wishlists', ['user_id' => $otherUser->id, 'product_id' => $product->id]);
    }

    public function test_header_badge_and_hearts_reflect_saved_products(): void
    {
        $saved = $this->product(['name' => 'Saved Lamp']);
        $this->product(['name' => 'Other Lamp']);
        Wishlist::create(['user_id' => $this->user->id, 'product_id' => $saved->id]);

        $response = $this->actingAs($this->user)->get(route('shop'))->assertOk();
        $response->assertSee(route('wishlist.index'), false)
            ->assertSee('js/frontend/wishlist.js', false)
            ->assertSee('data-product-id="' . $saved->id . '"', false);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/data-wishlist-count[^>]*>\s*1\s*</', $html);
        $this->assertSame(1, substr_count($html, 'aria-pressed="true"'));

        // Product page heart.
        $this->actingAs($this->user)
            ->get(route('product.detail', $saved->slug))
            ->assertOk()
            ->assertSee('id="wishlist-btn"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('js/frontend/wishlist.js', false);
    }
}
