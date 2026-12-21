<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('title'); // short name shown on the generated cover
            $table->string('type')->index();
            $table->string('platform')->index();
            $table->string('region')->index();
            $table->string('genre')->nullable()->index();
            $table->text('description');
            // Official store price, used to show the discount. All money is in euro cents.
            $table->unsignedInteger('retail_price_cents');
            $table->unsignedInteger('popularity')->default(0)->index();
            $table->date('released_on')->nullable();
            $table->string('cover_from', 7);
            $table->string('cover_to', 7);
            $table->timestamps();
        });

        Schema::create('sellers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('rating', 4, 2); // 0 to 10
            $table->unsignedInteger('reviews_count')->default(0);
            $table->timestamps();
        });

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price_cents');
            $table->timestamps();
            $table->unique(['product_id', 'seller_id']);
        });

        // One row per digital key. An offer's stock is the number of its unsold keys.
        Schema::create('product_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->string('code')->unique();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();
            $table->index(['offer_id', 'sold_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_keys');
        Schema::dropIfExists('offers');
        Schema::dropIfExists('sellers');
        Schema::dropIfExists('products');
    }
};
