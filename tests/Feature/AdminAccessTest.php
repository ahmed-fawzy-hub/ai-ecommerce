<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_customer_cannot_open_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/orders')->assertForbidden();
    }

    public function test_inactive_admin_cannot_open_admin_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create(['status' => false]))->get('/admin')->assertForbidden();
    }

    public function test_active_admin_can_open_admin_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/orders')->assertOk();
    }

    public function test_sign_up_form_cannot_make_an_admin(): void
    {
        $this->postJson(route('register.store'), [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'phone' => '01011112222',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_admin' => 1,
        ])->assertOk();

        $this->assertFalse(User::where('email', 'sneaky@example.com')->firstOrFail()->is_admin);
    }

    public function test_admin_can_grant_admin_access_but_not_change_their_own(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['status' => true]);
        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $customer->getKey()])
            ->fillForm(['is_admin' => true])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertTrue($customer->fresh()->is_admin);

        Livewire::test(EditUser::class, ['record' => $admin->getKey()])
            ->assertFormFieldIsDisabled('is_admin')
            ->assertFormFieldIsDisabled('status')
            ->call('save');
        $this->assertTrue($admin->fresh()->is_admin);
        $this->assertTrue($admin->fresh()->status);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'New Admin', 'email' => 'new-admin@example.com', 'password' => 'password123', 'is_admin' => true, 'status' => true])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertTrue(User::where('email', 'new-admin@example.com')->firstOrFail()->is_admin);
    }

    public function test_make_admin_command(): void
    {
        $user = User::factory()->create(['email' => 'boss@example.com']);

        $this->artisan('app:make-admin', ['email' => 'boss@example.com'])
            ->expectsOutput('boss@example.com is now an admin.')
            ->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);

        $this->artisan('app:make-admin', ['email' => 'boss@example.com', '--revoke' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->is_admin);

        $this->artisan('app:make-admin', ['email' => 'nobody@example.com'])->assertFailed();
    }
}
