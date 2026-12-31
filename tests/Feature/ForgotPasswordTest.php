<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['email' => 'sara@example.com', 'password' => 'oldpass123', 'status' => true]);
    }

    public function test_login_page_links_to_forgot_password_page(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'), false);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset your password')
            ->assertSee(route('password.email'), false);
    }

    public function test_reset_link_is_emailed_with_custom_template(): void
    {
        Notification::fake();

        $this->postJson(route('password.email'), ['email' => 'sara@example.com'])
            ->assertOk()
            ->assertJson(['status' => true]);

        Notification::assertSentTo($this->user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) {
            $html = (string) $notification->toMail($this->user)->render();

            return str_contains($html, 'Reset Password')
                && str_contains($html, 'This link expires in 60 minutes')
                && str_contains($html, route('password.reset', ['token' => $notification->token, 'email' => 'sara@example.com']));
        });
    }

    public function test_unknown_email_gets_the_same_answer_and_no_email(): void
    {
        Notification::fake();

        $known = $this->postJson(route('password.email'), ['email' => 'sara@example.com'])->json('message');
        $unknown = $this->postJson(route('password.email'), ['email' => 'nobody@example.com'])->assertOk()->json('message');

        $this->assertSame($known, $unknown);
        Notification::assertSentTimes(ResetPasswordNotification::class, 1);
    }

    public function test_email_is_validated_and_repeat_requests_are_throttled(): void
    {
        Notification::fake();

        $this->postJson(route('password.email'), ['email' => 'not-an-email'])->assertStatus(422)->assertJsonValidationErrors('email');

        $this->postJson(route('password.email'), ['email' => 'sara@example.com'])->assertOk();
        $this->postJson(route('password.email'), ['email' => 'sara@example.com'])
            ->assertStatus(429)
            ->assertJsonPath('errors.email.0', 'Please wait a minute before asking for another link.');
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        $token = Password::createToken($this->user);

        $this->get(route('password.reset', ['token' => $token, 'email' => 'sara@example.com']))
            ->assertOk()
            ->assertSee('Choose a new password')
            ->assertSee('value="sara@example.com"', false)
            ->assertSee('value="' . $token . '"', false);

        $this->postJson(route('password.update'), [
            'token' => $token,
            'email' => 'sara@example.com',
            'password' => 'newpass456',
            'password_confirmation' => 'newpass456',
        ])->assertOk()->assertJson(['status' => true, 'redirect' => route('login')]);

        $this->assertTrue(Hash::check('newpass456', $this->user->fresh()->password));

        $this->get(route('login'))->assertSee('Your password was reset.');
        $this->postJson(route('login.store'), ['email' => 'sara@example.com', 'password' => 'newpass456'])->assertOk();
    }

    public function test_token_works_only_once_and_bad_tokens_are_rejected(): void
    {
        $token = Password::createToken($this->user);
        $payload = ['token' => $token, 'email' => 'sara@example.com', 'password' => 'newpass456', 'password_confirmation' => 'newpass456'];

        $this->postJson(route('password.update'), $payload)->assertOk();

        $this->postJson(route('password.update'), ['password' => 'another789', 'password_confirmation' => 'another789'] + $payload)
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'This reset link is invalid or has expired. Please ask for a new one.');

        $this->postJson(route('password.update'), ['token' => 'fake'] + $payload)->assertStatus(422);
        $this->assertTrue(Hash::check('newpass456', $this->user->fresh()->password));
    }

    public function test_expired_token_is_rejected(): void
    {
        $token = Password::createToken($this->user);
        $this->travel(61)->minutes();

        $this->postJson(route('password.update'), [
            'token' => $token, 'email' => 'sara@example.com', 'password' => 'newpass456', 'password_confirmation' => 'newpass456',
        ])->assertStatus(422);

        $this->assertTrue(Hash::check('oldpass123', $this->user->fresh()->password));
    }

    public function test_new_password_must_be_strong_and_confirmed(): void
    {
        $token = Password::createToken($this->user);

        $this->postJson(route('password.update'), ['token' => $token, 'email' => 'sara@example.com', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertStatus(422)->assertJsonValidationErrors('password');

        $this->postJson(route('password.update'), ['token' => $token, 'email' => 'sara@example.com', 'password' => 'newpass456', 'password_confirmation' => 'nope'])
            ->assertStatus(422)->assertJsonPath('errors.password.0', 'Password confirmation does not match.');
    }

    public function test_signed_in_user_is_redirected_away(): void
    {
        $this->actingAs($this->user)->get(route('password.request'))->assertRedirect();
    }
}
