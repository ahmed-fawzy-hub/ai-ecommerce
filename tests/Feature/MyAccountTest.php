<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MyAccountTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'name' => 'Sara Ali',
            'email' => 'sara@example.com',
            'phone' => '01000000001',
            'password' => 'oldpass123',
            'status' => true,
        ]);
    }

    protected function address(array $overrides = []): Address
    {
        return Address::create(array_merge([
            'user_id' => $this->user->id,
            'name' => 'Home',
            'phone' => '1',
            'address_line' => '12 Nile St',
            'city' => 'Cairo',
            'country' => 'Egypt',
        ], $overrides));
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('account.index'))->assertRedirect(route('login'));
        $this->postJson(route('account.update'), [])->assertUnauthorized();
    }

    public function test_account_page_shows_details_addresses_and_links(): void
    {
        $this->address(['is_default' => true]);

        $this->actingAs($this->user)
            ->get(route('account.index'))
            ->assertOk()
            ->assertSee('value="Sara Ali"', false)
            ->assertSee('value="01000000001"', false)
            ->assertSee('sara@example.com')
            ->assertSee('12 Nile St, Cairo, Egypt')
            ->assertSee(route('orders.index'), false)
            ->assertSee('js/frontend/account.js', false);

        // Header links to the account page.
        $this->actingAs($this->user)->get(route('home'))->assertSee(route('account.index'), false);
    }

    public function test_user_can_update_name_and_phone_but_not_email(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('account.update'), ['name' => 'Sara Mohamed', 'phone' => '01099999999', 'email' => 'hacker@example.com'])
            ->assertOk()
            ->assertJson(['status' => true, 'message' => 'Your account details were updated.', 'user' => ['name' => 'Sara Mohamed']]);

        $fresh = $this->user->fresh();
        $this->assertSame('Sara Mohamed', $fresh->name);
        $this->assertSame('01099999999', $fresh->phone);
        $this->assertSame('sara@example.com', $fresh->email);
    }

    public function test_update_validates_fields_and_unique_phone(): void
    {
        User::factory()->create(['phone' => '01055555555']);

        $this->actingAs($this->user)
            ->postJson(route('account.update'), ['name' => 'ab', 'phone' => '01055555555'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name'])
            ->assertJsonPath('errors.phone.0', 'This mobile number is already registered.');

        // Keeping your own phone is fine.
        $this->actingAs($this->user)
            ->postJson(route('account.update'), ['name' => 'Sara Ali', 'phone' => '01000000001'])
            ->assertOk();
    }

    public function test_user_can_change_password(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('account.password'), [
                'current_password' => 'oldpass123',
                'password' => 'newpass456',
                'password_confirmation' => 'newpass456',
            ])
            ->assertOk()
            ->assertJson(['status' => true, 'message' => 'Your password was changed.']);

        $this->assertTrue(Hash::check('newpass456', $this->user->fresh()->password));
        $this->assertAuthenticatedAs($this->user);

        // The new password works for login.
        $this->post(route('logout'));
        $this->postJson(route('login.store'), ['email' => 'sara@example.com', 'password' => 'newpass456'])->assertOk();
    }

    public function test_change_password_rules(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('account.password'), ['current_password' => 'wrong', 'password' => 'newpass456', 'password_confirmation' => 'newpass456'])
            ->assertStatus(422)
            ->assertJsonPath('errors.current_password.0', 'Your current password is incorrect.');

        $this->actingAs($this->user)
            ->postJson(route('account.password'), ['current_password' => 'oldpass123', 'password' => 'short1', 'password_confirmation' => 'short1'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->actingAs($this->user)
            ->postJson(route('account.password'), ['current_password' => 'oldpass123', 'password' => 'onlyletters', 'password_confirmation' => 'onlyletters'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->actingAs($this->user)
            ->postJson(route('account.password'), ['current_password' => 'oldpass123', 'password' => 'newpass456', 'password_confirmation' => 'different789'])
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'Password confirmation does not match.');

        $this->actingAs($this->user)
            ->postJson(route('account.password'), ['current_password' => 'oldpass123', 'password' => 'oldpass123', 'password_confirmation' => 'oldpass123'])
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'The new password must be different from your current password.');

        $this->assertTrue(Hash::check('oldpass123', $this->user->fresh()->password));
    }

    public function test_addresses_can_be_set_default_and_deleted(): void
    {
        $home = $this->address(['name' => 'Home', 'is_default' => true]);
        $work = $this->address(['name' => 'Work']);

        $this->actingAs($this->user)->postJson(route('account.addresses.default', $work))->assertOk();
        $this->assertTrue($work->fresh()->is_default);
        $this->assertFalse($home->fresh()->is_default);

        // Deleting the default hands it to the remaining address.
        $this->actingAs($this->user)->deleteJson(route('account.addresses.destroy', $work))->assertOk();
        $this->assertDatabaseMissing('addresses', ['id' => $work->id]);
        $this->assertTrue($home->fresh()->is_default);
    }

    public function test_cannot_touch_another_users_address(): void
    {
        $foreign = Address::create(['user_id' => User::factory()->create()->id, 'name' => 'X', 'phone' => '1', 'address_line' => 'x', 'city' => 'x', 'country' => 'x']);

        $this->actingAs($this->user)->deleteJson(route('account.addresses.destroy', $foreign))->assertNotFound();
        $this->actingAs($this->user)->postJson(route('account.addresses.default', $foreign))->assertNotFound();
        $this->assertDatabaseHas('addresses', ['id' => $foreign->id]);
    }
}
