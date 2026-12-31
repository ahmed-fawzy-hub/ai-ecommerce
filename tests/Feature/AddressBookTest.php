<?php

namespace Tests\Feature;

use App\Filament\Resources\ShippingMethods\Pages\CreateShippingMethod;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Support\Countries;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AddressBookTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sara Ali', 'phone' => '+20 100 123 4567', 'address_line' => '12 Nile St', 'city' => 'Cairo',
            'state' => 'Cairo', 'country' => 'Egypt', 'postal_code' => '11511',
        ], $overrides);
    }

    protected function address(array $overrides = []): Address
    {
        return $this->user->addresses()->create($this->payload($overrides));
    }

    public function test_account_page_has_add_and_edit_controls_and_country_list(): void
    {
        $address = $this->address(['is_default' => true]);

        $this->actingAs($this->user)->get(route('account.index'))
            ->assertOk()
            ->assertSee('id="add-address-btn"', false)
            ->assertSee('data-edit-address', false)
            ->assertSee('&quot;address_line&quot;:&quot;12 Nile St&quot;', false)
            ->assertSee(route('account.addresses.store'), false)
            ->assertSee('<option value="United Arab Emirates">', false)
            ->assertSee('data-default="Egypt"', false);
    }

    public function test_customer_can_add_addresses_and_first_one_becomes_default(): void
    {
        $this->actingAs($this->user)->postJson(route('account.addresses.store'), $this->payload())
            ->assertCreated()
            ->assertJson(['status' => true, 'address' => ['city' => 'Cairo', 'is_default' => true]]);

        $this->actingAs($this->user)->postJson(route('account.addresses.store'), $this->payload(['city' => 'Giza']))
            ->assertCreated()
            ->assertJsonPath('address.is_default', false);

        // Marked default: takes over.
        $this->actingAs($this->user)->postJson(route('account.addresses.store'), $this->payload(['city' => 'Alexandria', 'is_default' => '1']))
            ->assertCreated();

        $this->assertSame(['Alexandria'], $this->user->addresses()->where('is_default', true)->pluck('city')->all());
        $this->assertSame(3, $this->user->addresses()->count());
    }

    public function test_country_must_come_from_the_list_and_is_normalized(): void
    {
        $this->actingAs($this->user)->postJson(route('account.addresses.store'), $this->payload(['country' => 'Narnia']))
            ->assertStatus(422)
            ->assertJsonPath('errors.country.0', 'Please choose a country from the list.');

        $this->actingAs($this->user)->postJson(route('account.addresses.store'), $this->payload(['country' => '  saudi   ARABIA ']))
            ->assertCreated()
            ->assertJsonPath('address.country', 'Saudi Arabia');
    }

    public function test_address_fields_are_validated(): void
    {
        $this->actingAs($this->user)->postJson(route('account.addresses.store'), ['phone' => 'call me'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'phone', 'address_line', 'city', 'country']);
    }

    public function test_customer_can_edit_own_address_and_make_it_default(): void
    {
        $first = $this->address(['is_default' => true]);
        $second = $this->address(['city' => 'Giza']);

        $this->actingAs($this->user)->putJson(route('account.addresses.update', $second), $this->payload(['address_line' => '5 Pyramids Rd', 'city' => 'Giza', 'is_default' => '1']))
            ->assertOk()
            ->assertJson(['message' => 'Address updated.', 'address' => ['address_line' => '5 Pyramids Rd', 'is_default' => true]]);

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);

        // Unchecking "default" on the default address does not leave the customer without one.
        $this->actingAs($this->user)->putJson(route('account.addresses.update', $second), $this->payload(['city' => 'Giza']))->assertOk();
        $this->assertTrue($second->fresh()->is_default);
    }

    public function test_cannot_edit_someone_elses_address(): void
    {
        $foreign = User::factory()->create()->addresses()->create($this->payload());

        $this->actingAs($this->user)->putJson(route('account.addresses.update', $foreign), $this->payload(['city' => 'Hacked']))->assertNotFound();
        $this->assertSame('Cairo', $foreign->fresh()->city);
    }

    public function test_address_limit(): void
    {
        foreach (range(1, 10) as $i) {
            $this->address(['city' => "City {$i}"]);
        }

        $this->actingAs($this->user)->postJson(route('account.addresses.store'), $this->payload())
            ->assertStatus(422)
            ->assertJson(['message' => 'You can save up to 10 addresses. Please delete one first.']);
    }

    public function test_checkout_uses_country_list_and_rejects_free_text(): void
    {
        Mail::fake();
        $category = Category::create(['name' => 'General', 'slug' => 'general', 'status' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Lamp', 'slug' => 'lamp', 'price' => 40, 'sku' => 'L1', 'stock' => 5, 'status' => true]);
        CartItem::create(['user_id' => $this->user->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($this->user)->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('<select id="country" name="country"', false)
            ->assertSee('<option value="Egypt" selected>', false);

        $order = fn (string $country) => $this->actingAs($this->user)->from(route('checkout.index'))->post(route('checkout.store'), $this->payload([
            'address_id' => 'new', 'country' => $country, 'save_address' => '0', 'shipping_method' => 'standard', 'payment_method' => 'cod',
        ]));

        $order('Egyptland')->assertSessionHasErrors(['country' => 'Please choose a country from the list.']);
        $order('egypt')->assertRedirect();
        $this->assertDatabaseHas('orders', ['shipping_country' => 'Egypt']);
    }

    public function test_shipping_method_countries_use_the_same_list(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateShippingMethod::class)
            ->fillForm(['name' => 'Gulf', 'code' => 'gulf', 'cost' => 20, 'countries' => ['Saudi Arabia', 'United Arab Emirates']])
            ->call('create')
            ->assertHasNoFormErrors();

        $method = ShippingMethod::where('code', 'gulf')->first();
        $this->assertSame(['Saudi Arabia', 'United Arab Emirates'], $method->countries);
        $this->assertTrue($method->shipsTo(Countries::normalize('united arab emirates')));

        Livewire::test(CreateShippingMethod::class)
            ->fillForm(['name' => 'Bad', 'code' => 'bad', 'cost' => 1, 'countries' => ['Narnia']])
            ->call('create')
            ->assertHasFormErrors(['countries.0']);
    }
}
