<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Order-value shipping tiers, e.g. from $0 -> $8, from $50 -> $5, from $100 -> free.
 * Stored as a sorted list of {from, cost}; a method without tiers keeps using its single cost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipping_methods', function (Blueprint $table) {
            $table->json('rates')->nullable()->after('cost');
        });
    }

    public function down(): void
    {
        Schema::table('shipping_methods', function (Blueprint $table) {
            $table->dropColumn('rates');
        });
    }
};
