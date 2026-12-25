<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Role;
use App\Models\Size;
use App\Models\Topping;
use App\Models\ToppingConflict;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminStabilizationTest extends TestCase
{
    private Role $adminRole;
    private Role $baristaRole;
    private Role $customerRole;
    private User $admin;
    private User $barista;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $this->setUpSchema();

        $this->adminRole = Role::create(['name' => 'admin']);
        $this->baristaRole = Role::create(['name' => 'barista']);
        $this->customerRole = Role::create(['name' => 'customer']);

        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@t.local', 'phone' => '0900000001', 'password' => 'password123', 'role_id' => $this->adminRole->id, 'status' => 'active']);
        $this->barista = User::create(['name' => 'Barista', 'email' => 'barista@t.local', 'phone' => '0900000002', 'password' => 'password123', 'role_id' => $this->baristaRole->id, 'status' => 'active']);
        $this->customer = User::create(['name' => 'Customer', 'email' => 'cust@t.local', 'phone' => '0911111111', 'password' => 'password123', 'role_id' => $this->customerRole->id, 'status' => 'active']);
    }

    private function setUpSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->nullable()->constrained('roles');
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('avatar')->nullable();
            $table->string('status')->default('active');
            $table->rememberToken();
            $table->timestamps();
        });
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
            $table->foreignId('category_id')->constrained('categories');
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
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('size_id')->constrained('sizes');
            $table->unsignedBigInteger('price');
            $table->string('status')->default('active');
            $table->timestamps();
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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('delivery_staff_id')->nullable()->constrained('users');
            $table->string('order_code')->unique();
            $table->string('delivery_method');
            $table->text('delivery_address')->nullable();
            $table->string('receiver_name')->nullable();
            $table->string('receiver_phone')->nullable();
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('delivery_fee')->default(0);
            $table->unsignedBigInteger('total_amount');
            $table->string('payment_method');
            $table->string('payment_status')->default('unpaid');
            $table->string('order_status')->default('pending');
            $table->text('note')->nullable();
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name');
            $table->string('size_name');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedTinyInteger('sugar_level')->default(100);
            $table->string('ice_level')->default('100');
            $table->unsignedBigInteger('subtotal');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function test_admin_can_assign_toppings_to_product_and_manage_conflicts(): void
    {
        $cat = Category::create(['name' => 'Trà Sữa', 'status' => 'active']);
        $size = Size::create(['name' => 'M']);
        $t1 = Topping::create(['name' => 'Trân châu', 'price' => 8000, 'status' => 'active']);
        $t2 = Topping::create(['name' => 'Kem Cheese', 'price' => 12000, 'status' => 'active']);

        // Create product with toppings
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'category_id' => $cat->id,
            'name' => 'Trà Sữa Mới',
            'status' => 'active',
            'sizes' => [['size_id' => $size->id, 'price' => 35000]],
            'toppings' => [$t1->id, $t2->id],
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', 'Trà Sữa Mới')->first();
        $this->assertCount(2, $product->toppings);

        // Self-conflict rejected
        $this->actingAs($this->admin)->post(route('admin.topping-conflicts.store'), [
            'topping_id' => $t1->id,
            'conflicting_topping_id' => $t1->id,
            'type' => 'block',
            'reason' => 'Self',
        ])->assertSessionHasErrors(['conflicting_topping_id']);

        // Valid conflict with reversed order normalized to min < max
        $this->actingAs($this->admin)->post(route('admin.topping-conflicts.store'), [
            'topping_id' => $t2->id,
            'conflicting_topping_id' => $t1->id,
            'type' => 'warning',
            'reason' => 'Hơi béo',
            'is_active' => 1,
        ])->assertRedirect(route('admin.topping-conflicts.index'));

        $conflict = ToppingConflict::first();
        $this->assertSame($t1->id, $conflict->topping_id);
        $this->assertSame($t2->id, $conflict->conflicting_topping_id);

        // Duplicate reversed pair blocked
        $this->actingAs($this->admin)->post(route('admin.topping-conflicts.store'), [
            'topping_id' => $t1->id,
            'conflicting_topping_id' => $t2->id,
            'type' => 'block',
            'reason' => 'Dup',
        ])->assertSessionHas('error');

        // Toggle off
        $this->actingAs($this->admin)->patch(route('admin.topping-conflicts.toggle', $conflict))
            ->assertSessionHas('success');
        $this->assertFalse($conflict->fresh()->is_active);

        // Barista forbidden
        $this->actingAs($this->barista)->get(route('admin.topping-conflicts.index'))->assertForbidden();
    }

    public function test_dashboard_metrics_exclude_unpaid_refunded_and_cancelled(): void
    {
        $cat = Category::create(['name' => 'Trà', 'status' => 'active']);
        $prod = Product::create(['category_id' => $cat->id, 'name' => 'Trà Đào', 'status' => 'active']);

        // 1. Completed & paid (50,000) -> counts in revenue, AOV, active value, popular products
        $o1 = Order::create([
            'user_id' => $this->customer->id,
            'order_code' => 'O-1',
            'delivery_method' => 'pickup',
            'subtotal' => 50000,
            'delivery_fee' => 0,
            'total_amount' => 50000,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);
        OrderItem::create(['order_id' => $o1->id, 'product_id' => $prod->id, 'product_name' => 'Trà Đào', 'size_name' => 'M', 'unit_price' => 50000, 'quantity' => 2, 'subtotal' => 50000]);

        // 2. Unpaid pending (30,000) -> NOT in realized revenue, YES in activeOrdersValue
        Order::create([
            'user_id' => $this->customer->id,
            'order_code' => 'O-2',
            'delivery_method' => 'pickup',
            'subtotal' => 30000,
            'delivery_fee' => 0,
            'total_amount' => 30000,
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        // 3. Cancelled (40,000) -> NOT in revenue, NOT in active value, NOT in popular products
        $o3 = Order::create([
            'user_id' => $this->customer->id,
            'order_code' => 'O-3',
            'delivery_method' => 'pickup',
            'subtotal' => 40000,
            'delivery_fee' => 0,
            'total_amount' => 40000,
            'payment_method' => 'banking',
            'payment_status' => 'refunded',
            'order_status' => 'cancelled',
        ]);
        OrderItem::create(['order_id' => $o3->id, 'product_id' => $prod->id, 'product_name' => 'Trà Đào', 'size_name' => 'M', 'unit_price' => 40000, 'quantity' => 5, 'subtotal' => 40000]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('totalRevenue', 50000)
            ->assertViewHas('paidOrdersCount', 1)
            ->assertViewHas('activeOrdersValue', 80000)
            ->assertViewHas('totalOrders', 3)
            ->assertViewHas('completedOrders', 1)
            ->assertViewHas('averageOrder', 50000)
            ->assertViewHas('totalCustomers', 1);

        $popular = $response->viewData('popularProducts');
        $this->assertCount(1, $popular);
        $this->assertSame(2, (int) $popular->first()->sold_qty);
    }
}
