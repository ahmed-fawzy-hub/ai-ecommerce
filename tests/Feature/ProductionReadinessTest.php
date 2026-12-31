<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_page_shows_store_404_page(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Back to Home')
            ->assertSee('noindex', false);
    }

    public function test_server_error_hides_details_when_debug_is_off(): void
    {
        config(['app.debug' => false]);
        Route::get('/__boom', fn () => throw new RuntimeException('secret database password 123'));

        $this->get('/__boom')
            ->assertStatus(500)
            ->assertSee('Something went wrong')
            ->assertDontSee('secret database password 123');
    }

    public function test_production_seeding_creates_no_demo_accounts(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])
            ->expectsOutputToContain('demo users were not created')
            ->assertSuccessful();

        $this->assertSame(0, User::count());
        $this->assertDatabaseMissing('users', ['email' => 'admin@example.com']);
        $this->assertGreaterThan(0, \App\Models\Product::count());
    }

    public function test_local_seeding_still_creates_demo_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@example.com', 'is_admin' => true]);
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    }
}
