<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            ['code' => 'WELCOME10', 'description' => '10% off your order', 'type' => 'percentage', 'value' => 10, 'max_discount' => 50],
            ['code' => 'SAVE20', 'description' => '$20 off orders over $100', 'type' => 'fixed', 'value' => 20, 'min_cart_amount' => 100],
            ['code' => 'EXPIRED5', 'description' => 'Example of an expired coupon', 'type' => 'percentage', 'value' => 5, 'expires_at' => now()->subDay()],
        ];

        foreach ($coupons as $coupon) {
            Coupon::updateOrCreate(['code' => $coupon['code']], $coupon + ['status' => true]);
        }
    }
}
