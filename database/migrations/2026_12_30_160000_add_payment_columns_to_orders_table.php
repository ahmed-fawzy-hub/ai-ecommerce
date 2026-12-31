<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('paypal_order_id', 50)->nullable()->unique()->after('payment_status');
            $table->string('payment_reference', 100)->nullable()->after('paypal_order_id');
            $table->timestamp('paid_at')->nullable()->after('payment_reference');
            // Set when the items were taken out of stock (at placement for cash on delivery, after payment for PayPal).
            $table->timestamp('stock_reduced_at')->nullable()->after('paid_at');
        });

        // Orders placed before this change already had their stock reduced at checkout.
        DB::table('orders')->whereNull('stock_reduced_at')->update(['stock_reduced_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['paypal_order_id']);
            $table->dropColumn(['paypal_order_id', 'payment_reference', 'paid_at', 'stock_reduced_at']);
        });
    }
};
