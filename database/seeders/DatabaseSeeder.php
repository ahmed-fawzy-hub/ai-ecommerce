<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Demo accounts have the password "password": never create them on a live site.
        $demoAccounts = ! app()->isProduction();

        if ($demoAccounts) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        $this->call(CategorySeeder::class);
        $this->call(ProductSeeder::class);
        $this->call(ProductImageSeeder::class);
        $this->call(ProductVariantSeeder::class);
        $this->call(BrandSeeders::class);
        $this->call(AttributeSeeder::class);
        if ($demoAccounts) {
            $this->call(UserSeeder::class);
        } else {
            $this->command?->warn('Production: demo users were not created. Register on the site, then run: php artisan app:make-admin your@email.com');
        }
        $this->call(CouponSeeder::class);
    }
}
