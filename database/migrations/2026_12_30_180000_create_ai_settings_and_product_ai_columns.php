<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->json('key_features')->nullable()->after('short_description');
            $table->json('faqs')->nullable()->after('key_features');
            $table->json('specifications')->nullable()->after('faqs');
            $table->string('specs_source_url', 500)->nullable()->after('specifications');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['key_features', 'faqs', 'specifications', 'specs_source_url']);
        });

        Schema::dropIfExists('ai_settings');
    }
};
