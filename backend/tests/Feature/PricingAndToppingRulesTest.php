<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Topping;
use App\Models\ToppingConflict;
use App\Services\PricingService;
use App\Services\ToppingConflictService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PricingAndToppingRulesTest extends TestCase
{
    private PricingService $pricingService;
    private ToppingConflictService $toppingService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $this->setUpMinimalSchema();
        $this->pricingService = app(PricingService::class);
        $this->toppingService = app(ToppingConflictService::class);
    }

    private function setUpMinimalSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories');
            $table->string('name')->unique();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('toppings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedBigInteger('price');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('product_toppings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('topping_id')->constrained('toppings');
            $table->timestamps();
            $table->unique(['product_id', 'topping_id']);
        });

        DB::statement('
            CREATE TABLE topping_conflicts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                topping_id INTEGER NOT NULL,
                conflicting_topping_id INTEGER NOT NULL,
                type TEXT NOT NULL CHECK (type IN (\'block\', \'warning\')),
                reason TEXT NOT NULL,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NULL,
                updated_at TEXT NULL,
                UNIQUE (topping_id, conflicting_topping_id),
                CHECK (topping_id < conflicting_topping_id),
                FOREIGN KEY (topping_id) REFERENCES toppings(id),
                FOREIGN KEY (conflicting_topping_id) REFERENCES toppings(id)
            )
        ');
    }

    public function test_pricing_calculations_use_integer_vnd_and_exact_formulas(): void
    {
        // No toppings, 1 cup
        $res0 = $this->pricingService->calculateItemPrices(35000, [], 1);
        $this->assertSame(0, $res0['topping_total_per_cup']);
        $this->assertSame(35000, $res0['cup_price']);
        $this->assertSame(35000, $res0['item_subtotal']);

        // Multiple toppings with portions, 3 cups
        $res1 = $this->pricingService->calculateItemPrices(40000, [
            ['price' => 8000, 'quantity' => 2],
            ['price' => 12000, 'quantity' => 1],
        ], 3);
        $this->assertSame(28000, $res1['topping_total_per_cup']);
        $this->assertSame(68000, $res1['cup_price']);
        $this->assertSame(204000, $res1['item_subtotal']);
    }

    public function test_delivery_fee_and_free_shipping_threshold(): void
    {
        $this->assertSame(0, $this->pricingService->calculateDeliveryFee('pickup', 50000));
        $this->assertSame(15000, $this->pricingService->calculateDeliveryFee('delivery', 149999));
        $this->assertSame(0, $this->pricingService->calculateDeliveryFee('delivery', 150000));
        $this->assertSame(0, $this->pricingService->calculateDeliveryFee('delivery', 200000));

        $totals = $this->pricingService->calculateOrderTotals(100000, 'delivery');
        $this->assertSame(['subtotal' => 100000, 'delivery_fee' => 15000, 'total_amount' => 115000], $totals);
    }

    public function test_topping_quantity_limits_duplicates_and_conflicts(): void
    {
        $cat = Category::create(['name' => 'Trà Sữa', 'status' => 'active']);
        $product = Product::create(['category_id' => $cat->id, 'name' => 'Trà Sữa A', 'status' => 'active']);

        $toppings = [];
        for ($i = 1; $i <= 6; $i++) {
            $toppings[$i] = Topping::create(['name' => "Topping {$i}", 'price' => 5000, 'status' => 'active']);
        }
        $product->toppings()->attach(array_map(fn ($t) => $t->id, $toppings));

        // Block conflict: 1 + 2; Warning conflict: 3 + 4
        ToppingConflict::create([
            'topping_id' => $toppings[1]->id,
            'conflicting_topping_id' => $toppings[2]->id,
            'type' => 'block',
            'reason' => 'Không hợp vị',
            'is_active' => true,
        ]);
        ToppingConflict::create([
            'topping_id' => $toppings[3]->id,
            'conflicting_topping_id' => $toppings[4]->id,
            'type' => 'warning',
            'reason' => 'Hơi béo',
            'is_active' => true,
        ]);

        // Valid with warning (not blocked)
        $warn = $this->toppingService->validateSelectionWithQuantities($product, [
            ['topping_id' => $toppings[4]->id, 'quantity' => 2],
            ['topping_id' => $toppings[3]->id, 'quantity' => 1],
        ]);
        $this->assertTrue($warn['valid']);
        $this->assertCount(1, $warn['warnings']);
        // Sorted normalized_items
        $this->assertSame($toppings[3]->id, $warn['normalized_items'][0]['topping_id']);

        // Block conflict rejected
        $block = $this->toppingService->validateSelectionWithQuantities($product, [
            ['topping_id' => $toppings[1]->id, 'quantity' => 1],
            ['topping_id' => $toppings[2]->id, 'quantity' => 1],
        ]);
        $this->assertFalse($block['valid']);

        // Duplicate topping ID rejected
        $dup = $this->toppingService->validateSelectionWithQuantities($product, [
            ['topping_id' => $toppings[3]->id, 'quantity' => 1],
            ['topping_id' => $toppings[3]->id, 'quantity' => 1],
        ]);
        $this->assertFalse($dup['valid']);

        // Exceeds max_quantity_per_topping (2)
        $tooManyQty = $this->toppingService->validateSelectionWithQuantities($product, [
            ['topping_id' => $toppings[3]->id, 'quantity' => 3],
        ]);
        $this->assertFalse($tooManyQty['valid']);

        // Exceeds max_types (5)
        $tooManyTypes = $this->toppingService->validateSelectionWithQuantities($product, [
            ['topping_id' => $toppings[1]->id, 'quantity' => 1],
            ['topping_id' => $toppings[2]->id, 'quantity' => 1],
            ['topping_id' => $toppings[3]->id, 'quantity' => 1],
            ['topping_id' => $toppings[4]->id, 'quantity' => 1],
            ['topping_id' => $toppings[5]->id, 'quantity' => 1],
            ['topping_id' => $toppings[6]->id, 'quantity' => 1],
        ]);
        $this->assertFalse($tooManyTypes['valid']);

        // Exceeds max_total_portions (6): 4 types × 2 = 8
        $tooManyPortions = $this->toppingService->validateSelectionWithQuantities($product, [
            ['topping_id' => $toppings[3]->id, 'quantity' => 2],
            ['topping_id' => $toppings[4]->id, 'quantity' => 2],
            ['topping_id' => $toppings[5]->id, 'quantity' => 2],
            ['topping_id' => $toppings[6]->id, 'quantity' => 2],
        ]);
        $this->assertFalse($tooManyPortions['valid']);
    }

    public function test_config_huvy_cup_defaults(): void
    {
        $this->assertSame(15000, config('huvy_cup.delivery_fee'));
        $this->assertSame(150000, config('huvy_cup.free_shipping_threshold'));
        $this->assertSame([0, 30, 50, 70, 100], config('huvy_cup.sugar_levels'));
        $this->assertSame([0, 30, 50, 70, 100], config('huvy_cup.ice_levels'));
        $this->assertSame(5, config('huvy_cup.topping.max_types'));
        $this->assertSame(2, config('huvy_cup.topping.max_quantity_per_topping'));
        $this->assertSame(6, config('huvy_cup.topping.max_total_portions'));
        $this->assertSame(['cash', 'banking'], config('huvy_cup.payment_methods'));
    }
}
