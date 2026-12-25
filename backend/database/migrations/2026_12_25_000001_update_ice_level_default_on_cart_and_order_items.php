<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->string('ice_level')->default('100')->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('ice_level')->default('100')->change();
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->string('ice_level')->default('normal')->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('ice_level')->default('normal')->change();
        });
    }
};
