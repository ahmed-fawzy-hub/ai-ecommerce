<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 50)->unique(); // stored on orders.shipping_method
            $table->string('description')->nullable();
            $table->decimal('cost', 10, 2)->default(0);
            $table->decimal('free_over', 10, 2)->nullable();   // free when the order reaches this amount
            $table->decimal('min_order', 10, 2)->nullable();   // only offered from this amount
            $table->json('countries')->nullable();             // null/empty = every country
            $table->boolean('status')->default(true);
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // Start with the methods that were in config/shop.php, with the same codes, so old orders keep their labels.
        $position = 0;
        foreach (config('shop.shipping', []) as $code => $method) {
            DB::table('shipping_methods')->insert([
                'name' => $method['label'],
                'code' => $code,
                'description' => $method['description'] ?? null,
                'cost' => $method['cost'] ?? 0,
                'free_over' => $method['free_over'] ?? null,
                'status' => true,
                'is_default' => $code === config('shop.default_shipping'),
                'position' => $position++,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_methods');
    }
};
