<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_page_renders_successfully(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertSee('Create New Account')
            ->assertSee('id="registerForm"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_user_can_register_via_ajax_and_is_saved_with_hashed_password(): void
    {
        $response = $this->postJson(route('register.store'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '01012345678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJson([
                'status' => true,
                'message' => 'User registered successfully',
            ]);

        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '01012345678',
            'status' => 1,
        ]);

        $user = User::where('email', 'john@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertNotSame('secret123', $user->password);
    }

    public function test_registration_requires_all_fields(): void
    {
        $response = $this->postJson(route('register.store'), []);

        $response->assertStatus(422)
            ->assertJson(['status' => false])
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'password']);
    }

    public function test_registration_rejects_duplicate_email_and_phone(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'phone' => '01099998888',
            'password' => Hash::make('secret123'),
            'status' => 1,
        ]);

        $response = $this->postJson(route('register.store'), [
            'name' => 'New User',
            'email' => 'existing@example.com',
            'phone' => '01099998888',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(422)
            ->assertJson(['status' => false])
            ->assertJsonValidationErrors(['email', 'phone']);
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        $response = $this->postJson(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '01122334455',
            'password' => 'secret123',
            'password_confirmation' => 'different123',
        ]);

        $response->assertStatus(422)
            ->assertJson(['status' => false])
            ->assertJsonValidationErrors(['password']);

        $this->assertDatabaseMissing('users', ['email' => 'jane@example.com']);
    }
}
