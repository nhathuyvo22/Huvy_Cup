<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topping_conflicts', function (Blueprint $table) {
            $table->id();

            // Topping thứ nhất
            $table->foreignId('topping_id')
                ->constrained('toppings')
                ->restrictOnDelete();

            // Topping thứ hai
            $table->foreignId('conflicting_topping_id')
                ->constrained('toppings')
                ->restrictOnDelete();

            // block hoặc warning
            $table->enum('type', ['block', 'warning']);

            // Lý do xung đột
            $table->string('reason');

            // Trạng thái quy tắc
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Một cặp chỉ được lưu một lần
            $table->unique(
                ['topping_id', 'conflicting_topping_id'],
                'topping_conflicts_pair_unique'
            );
        });

        // Chuẩn hóa: topping_id luôn nhỏ hơn conflicting_topping_id
        DB::statement('ALTER TABLE topping_conflicts ADD CONSTRAINT chk_topping_conflicts_order CHECK (topping_id < conflicting_topping_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('topping_conflicts');
    }
};
