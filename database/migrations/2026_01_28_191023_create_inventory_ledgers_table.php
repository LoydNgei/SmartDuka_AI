<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inventory_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['sale', 'restock', 'adjustment']);
            $table->integer('quantity');
            $table->integer('stock_after'); // snapshot of stock after transaction
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'created_at']); // for daily insights queries
            $table->index(['shop_id', 'type', 'created_at']); // for sales analytics
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_ledgers');
    }
};
