<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '01012345678',
            'password' => Hash::make('secret123'),
            'status' => 1,
        ]);
    }

    public function test_authenticated_user_can_logout_and_session_is_invalidated(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->withSession(['custom_key' => 'custom_value']);

        $oldToken = session()->token();

        $response = $this->post(route('logout'));

        $response->assertRedirect('/');
        $this->assertGuest();
        $this->assertNull(session('custom_key'));
        $this->assertNotSame($oldToken, session()->token());
    }

    public function test_header_and_footer_show_guest_links_for_guests(): void
    {
        $header = view('frontend.partials.header')->render();
        $footer = view('frontend.partials.footer')->render();

        foreach ([$header, $footer] as $html) {
            $this->assertStringContainsString(route('register'), $html);
            $this->assertStringContainsString(route('login'), $html);
            $this->assertStringContainsString('Sign In', $html);
            $this->assertStringNotContainsString('My Account</a>', $html);
            $this->assertStringNotContainsString('action="' . route('logout') . '"', $html);
        }
    }

    public function test_header_and_footer_show_account_and_logout_for_authenticated_users(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $header = view('frontend.partials.header')->render();
        $footer = view('frontend.partials.footer')->render();

        $this->assertStringContainsString(e($user->name), $header);

        foreach ([$header, $footer] as $html) {
            $this->assertStringContainsString('My Account</a>', $html);
            $this->assertStringContainsString('Sign Out', $html);
            $this->assertStringContainsString('action="' . route('logout') . '"', $html);
            $this->assertStringNotContainsString(route('register'), $html);
            $this->assertStringNotContainsString(route('login'), $html);
            $this->assertStringNotContainsString('Sign In', $html);
        }
    }
}
