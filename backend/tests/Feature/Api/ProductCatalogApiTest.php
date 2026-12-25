<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Size;
use App\Models\Topping;
use App\Models\ToppingConflict;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductCatalogApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Guardrail: strictly in-memory SQLite, never touch real MySQL.
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $this->setUpMinimalSchema();
    }

    private function setUpMinimalSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('sizes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('product_sizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('size_id')->constrained('sizes')->restrictOnDelete();
            $table->unsignedBigInteger('price');
            $table->string('status')->default('active');
            $table->timestamps();
            $table->unique(['product_id', 'size_id']);
        });

        Schema::create('toppings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price');
            $table->string('image')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('product_toppings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('topping_id')->constrained('toppings')->restrictOnDelete();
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

    public function test_products_list_filters_visibility_and_computes_min_max_price(): void
    {
        $activeCat = Category::create(['name' => 'Trà Sữa', 'status' => 'active']);
        $inactiveCat = Category::create(['name' => 'Ẩn', 'status' => 'inactive']);
        $sizeS = Size::create(['name' => 'S']);
        $sizeL = Size::create(['name' => 'L']);

        $visible = Product::create([
            'category_id' => $activeCat->id,
            'name' => 'Trà Sữa Đường Đen',
            'image' => 'uploads/products/123_tra.png',
            'status' => 'active',
        ]);
        ProductSize::create(['product_id' => $visible->id, 'size_id' => $sizeS->id, 'price' => 30000, 'status' => 'active']);
        ProductSize::create(['product_id' => $visible->id, 'size_id' => $sizeL->id, 'price' => 45000, 'status' => 'active']);

        // Hidden: inactive product
        $inactiveProd = Product::create(['category_id' => $activeCat->id, 'name' => 'Ngừng bán', 'status' => 'inactive']);
        ProductSize::create(['product_id' => $inactiveProd->id, 'size_id' => $sizeS->id, 'price' => 20000, 'status' => 'active']);

        // Hidden: inactive category
        $inHiddenCat = Product::create(['category_id' => $inactiveCat->id, 'name' => 'Danh mục ẩn', 'status' => 'active']);
        ProductSize::create(['product_id' => $inHiddenCat->id, 'size_id' => $sizeS->id, 'price' => 20000, 'status' => 'active']);

        // Hidden: no active size
        $noActiveSize = Product::create(['category_id' => $activeCat->id, 'name' => 'Không size', 'status' => 'active']);
        ProductSize::create(['product_id' => $noActiveSize->id, 'size_id' => $sizeS->id, 'price' => 20000, 'status' => 'inactive']);

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id)
            ->assertJsonPath('data.0.min_price', 30000)
            ->assertJsonPath('data.0.max_price', 45000)
            ->assertJsonPath('data.0.image', asset('uploads/products/123_tra.png'))
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_products_list_supports_category_filter_search_and_pagination(): void
    {
        $cat1 = Category::create(['name' => 'Trà Sữa', 'status' => 'active']);
        $cat2 = Category::create(['name' => 'Cà Phê', 'status' => 'active']);
        $sizeM = Size::create(['name' => 'M']);

        foreach (['Trà Sữa A', 'Trà Sữa B', 'Trà Sữa C'] as $name) {
            $p = Product::create(['category_id' => $cat1->id, 'name' => $name, 'status' => 'active']);
            ProductSize::create(['product_id' => $p->id, 'size_id' => $sizeM->id, 'price' => 35000, 'status' => 'active']);
        }

        $coffee = Product::create(['category_id' => $cat2->id, 'name' => 'Cà Phê Đá', 'status' => 'active']);
        ProductSize::create(['product_id' => $coffee->id, 'size_id' => $sizeM->id, 'price' => 25000, 'status' => 'active']);

        $this->getJson("/api/products?category_id={$cat1->id}&per_page=2&page=1")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2);

        $this->getJson('/api/products?search=' . urlencode('Cà Phê'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $coffee->id);
    }

    public function test_product_detail_returns_active_sizes_toppings_conflicts_and_options(): void
    {
        $cat = Category::create(['name' => 'Trà Sữa', 'status' => 'active']);
        $sizeM = Size::create(['name' => 'M']);
        $sizeL = Size::create(['name' => 'L']);

        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'Trà Sữa Huvy',
            'image' => 'uploads/products/huvy.jpg',
            'status' => 'active',
        ]);
        ProductSize::create(['product_id' => $product->id, 'size_id' => $sizeM->id, 'price' => 35000, 'status' => 'active']);
        ProductSize::create(['product_id' => $product->id, 'size_id' => $sizeL->id, 'price' => 42000, 'status' => 'inactive']);

        $t1 = Topping::create(['name' => 'Trân châu đen', 'price' => 8000, 'status' => 'active']);
        $t2 = Topping::create(['name' => 'Kem Cheese', 'price' => 12000, 'status' => 'active']);
        $tInactive = Topping::create(['name' => 'Topping ẩn', 'price' => 5000, 'status' => 'inactive']);
        $product->toppings()->attach([$t1->id, $t2->id, $tInactive->id]);

        ToppingConflict::create([
            'topping_id' => $t1->id,
            'conflicting_topping_id' => $t2->id,
            'type' => 'warning',
            'reason' => 'Hơi béo',
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.image', asset('uploads/products/huvy.jpg'))
            ->assertJsonCount(1, 'data.sizes')
            ->assertJsonPath('data.sizes.0.price', 35000)
            ->assertJsonCount(2, 'data.toppings')
            ->assertJsonCount(1, 'data.topping_conflicts')
            ->assertJsonPath('data.sugar_levels', [0, 30, 50, 70, 100])
            ->assertJsonPath('data.ice_levels', [0, 30, 50, 70, 100])
            ->assertJsonPath('data.default_sugar_level', 100)
            ->assertJsonPath('data.default_ice_level', 100)
            ->assertJsonPath('data.topping_limits.max_types', 5)
            ->assertJsonPath('data.topping_limits.max_quantity_per_topping', 2)
            ->assertJsonPath('data.topping_limits.max_total_portions', 6);
    }

    public function test_product_detail_returns_404_when_missing_inactive_or_category_inactive(): void
    {
        $inactiveCat = Category::create(['name' => 'Hidden', 'status' => 'inactive']);
        $sizeM = Size::create(['name' => 'M']);

        $prodInHiddenCat = Product::create(['category_id' => $inactiveCat->id, 'name' => 'Hidden Prod', 'status' => 'active']);
        ProductSize::create(['product_id' => $prodInHiddenCat->id, 'size_id' => $sizeM->id, 'price' => 30000, 'status' => 'active']);

        $this->getJson('/api/products/99999')->assertNotFound();
        $this->getJson("/api/products/{$prodInHiddenCat->id}")->assertNotFound();
    }
}
