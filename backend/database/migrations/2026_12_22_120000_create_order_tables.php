<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('number')->unique(); // public identifier, cannot be guessed
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->unsignedInteger('total_cents');
            $table->timestamp('expires_at'); // until then the keys are reserved for payment
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_reference')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('offer_id')->nullable()->constrained()->nullOnDelete();
            // Copies: an order must not change when the seller later edits the offer.
            $table->string('product_name');
            $table->string('seller_name');
            $table->unsignedInteger('price_cents');
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();
        });

        // A key belongs to at most one order item: reserved for it at first, then sold.
        Schema::table('product_keys', function (Blueprint $table) {
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('reserved_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('product_keys', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_item_id');
            $table->dropColumn('reserved_until');
        });
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
