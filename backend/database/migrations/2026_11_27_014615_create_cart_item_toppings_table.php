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
        Schema::create('cart_item_toppings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cart_item_id')
                ->constrained('cart_items')
                ->cascadeOnDelete();

            $table->foreignId('topping_id')
                ->constrained('toppings')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(1);

            $table->timestamps();

            $table->unique(['cart_item_id', 'topping_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cart_item_toppings');
    }
};
