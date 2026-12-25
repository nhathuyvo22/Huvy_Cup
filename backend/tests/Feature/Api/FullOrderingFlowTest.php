<?php

namespace Tests\Feature\Api;

use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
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

class FullOrderingFlowTest extends TestCase
{
    private Role $adminRole;
    private Role $baristaRole;
    private Role $deliveryRole;
    private Role $customerRole;
    private User $customer;
    private User $otherCustomer;
    private User $admin;
    private User $barista;
    private User $deliveryStaff;
    private Product $product;
    private Size $sizeM;
    private Size $sizeL;
    private Topping $tBlack;
    private Topping $tWhite;
    private Topping $tCheese;
    private Topping $tPeach;

    protected function setUp(): void
    {
        parent::setUp();

        // Guardrail: strictly in-memory SQLite, never touch real MySQL.
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        // Configure test bank info (no real secrets)
        config([
            'huvy_cup.bank_info' => [
                'bank_name' => 'TestBank',
                'account_number' => '0000000000',
                'account_name' => 'TEST ACCOUNT',
            ],
        ]);

        $this->setUpSchema();

        $this->adminRole = Role::create(['name' => 'admin', 'description' => 'Admin']);
        $this->baristaRole = Role::create(['name' => 'barista', 'description' => 'Barista']);
        $this->deliveryRole = Role::create(['name' => 'delivery_staff', 'description' => 'Delivery Staff']);
        $this->customerRole = Role::create(['name' => 'customer', 'description' => 'Customer']);

        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'phone' => '0900000001', 'password' => 'password123', 'role_id' => $this->adminRole->id, 'status' => 'active']);
        $this->barista = User::create(['name' => 'Barista', 'email' => 'barista@test.local', 'phone' => '0900000002', 'password' => 'password123', 'role_id' => $this->baristaRole->id, 'status' => 'active']);
        $this->deliveryStaff = User::create(['name' => 'Shipper', 'email' => 'shipper@test.local', 'phone' => '0900000003', 'password' => 'password123', 'role_id' => $this->deliveryRole->id, 'status' => 'active']);
        $this->customer = User::create(['name' => 'Customer A', 'email' => 'a@test.local', 'phone' => '0911111111', 'password' => 'password123', 'role_id' => $this->customerRole->id, 'status' => 'active']);
        $this->otherCustomer = User::create(['name' => 'Customer B', 'email' => 'b@test.local', 'phone' => '0922222222', 'password' => 'password123', 'role_id' => $this->customerRole->id, 'status' => 'active']);

        $cat = Category::create(['name' => 'Trà Sữa', 'status' => 'active']);
        $this->sizeM = Size::create(['name' => 'M']);
        $this->sizeL = Size::create(['name' => 'L']);

        $this->product = Product::create(['category_id' => $cat->id, 'name' => 'Trà Sữa Huvy', 'status' => 'active']);
        ProductSize::create(['product_id' => $this->product->id, 'size_id' => $this->sizeM->id, 'price' => 35000, 'status' => 'active']);
        ProductSize::create(['product_id' => $this->product->id, 'size_id' => $this->sizeL->id, 'price' => 45000, 'status' => 'active']);

        $this->tBlack = Topping::create(['name' => 'Trân châu đen', 'price' => 8000, 'status' => 'active']);
        $this->tWhite = Topping::create(['name' => 'Trân châu trắng', 'price' => 10000, 'status' => 'active']);
        $this->tCheese = Topping::create(['name' => 'Kem Cheese', 'price' => 12000, 'status' => 'active']);
        $this->tPeach = Topping::create(['name' => 'Thạch đào', 'price' => 8000, 'status' => 'active']);
        $this->product->toppings()->attach([$this->tBlack->id, $this->tWhite->id, $this->tCheese->id, $this->tPeach->id]);

        ToppingConflict::create([
            'topping_id' => min($this->tBlack->id, $this->tWhite->id),
            'conflicting_topping_id' => max($this->tBlack->id, $this->tWhite->id),
            'type' => 'warning',
            'reason' => 'Quá nhiều trân châu',
            'is_active' => true,
        ]);

        ToppingConflict::create([
            'topping_id' => min($this->tCheese->id, $this->tPeach->id),
            'conflicting_topping_id' => max($this->tCheese->id, $this->tPeach->id),
            'type' => 'block',
            'reason' => 'Không hợp vị',
            'is_active' => true,
        ]);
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

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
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

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('recipient_name');
            $table->string('phone');
            $table->string('label')->nullable();
            $table->text('address');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users');
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('size_id')->constrained('sizes');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedTinyInteger('sugar_level')->default(100);
            $table->string('ice_level')->default('100');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('cart_item_toppings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_item_id')->constrained('cart_items')->cascadeOnDelete();
            $table->foreignId('topping_id')->constrained('toppings');
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();
            $table->unique(['cart_item_id', 'topping_id']);
        });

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

        Schema::create('order_item_toppings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('topping_id')->nullable()->constrained('toppings')->nullOnDelete();
            $table->string('topping_name');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('payment_method');
            $table->unsignedBigInteger('amount');
            $table->string('transaction_code')->nullable();
            $table->string('payment_status')->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('old_status')->nullable();
            $table->string('new_status');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('key', 128);
            $table->string('request_hash', 64);
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->unsignedSmallInteger('response_status');
            $table->longText('response_body');
            $table->timestamps();
            $table->unique(['user_id', 'key']);
        });
    }

    private function authHeaders(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer ' . $user->createToken('test')->plainTextToken];
    }

    public function test_cart_merge_split_conflicts_and_idor_protection(): void
    {
        $headers = $this->authHeaders($this->customer);

        // Add item with warning toppings (order 1)
        $res1 = $this->withHeaders($headers)->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'size_id' => $this->sizeM->id,
            'quantity' => 1,
            'sugar_level' => 70,
            'ice_level' => 50,
            'note' => '  Ít đá  ',
            'toppings' => [
                ['topping_id' => $this->tWhite->id, 'quantity' => 1],
                ['topping_id' => $this->tBlack->id, 'quantity' => 1],
            ],
        ]);
        $res1->assertCreated()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonCount(1, 'warnings');

        // Same config with REVERSED topping order MUST merge
        $res2 = $this->withHeaders($headers)->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'size_id' => $this->sizeM->id,
            'quantity' => 2,
            'sugar_level' => 70,
            'ice_level' => 50,
            'note' => 'Ít đá',
            'toppings' => [
                ['topping_id' => $this->tBlack->id, 'quantity' => 1],
                ['topping_id' => $this->tWhite->id, 'quantity' => 1],
            ],
        ]);
        $res2->assertCreated()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.quantity', 3);

        // Different note splits into a new row
        $res3 = $this->withHeaders($headers)->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'size_id' => $this->sizeM->id,
            'quantity' => 1,
            'sugar_level' => 70,
            'ice_level' => 50,
            'note' => 'Không ống hút',
            'toppings' => [],
        ]);
        $res3->assertCreated()->assertJsonCount(2, 'data.items');

        // Block conflict rejected with 422
        $this->withHeaders($headers)->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'size_id' => $this->sizeM->id,
            'quantity' => 1,
            'toppings' => [
                ['topping_id' => $this->tCheese->id, 'quantity' => 1],
                ['topping_id' => $this->tPeach->id, 'quantity' => 1],
            ],
        ])->assertUnprocessable();

        // Other customer cannot delete/update Customer A's cart item
        $itemId = $res1->json('data.items.0.id');
        $otherHeaders = $this->authHeaders($this->otherCustomer);
        $this->withHeaders($otherHeaders)->deleteJson("/api/cart/items/{$itemId}")->assertNotFound();

        // Clear cart
        $this->app['auth']->forgetGuards();
        $this->withHeaders($headers)->deleteJson('/api/cart')->assertOk()->assertJsonCount(0, 'data.items');
    }

    public function test_address_crud_default_promotion_and_idor(): void
    {
        $headers = $this->authHeaders($this->customer);

        // First address automatically becomes default
        $a1 = $this->withHeaders($headers)->postJson('/api/addresses', [
            'recipient_name' => 'A',
            'phone' => '+84 911 222 333',
            'address' => '123 Street',
        ])->assertCreated()->assertJsonPath('data.is_default', true)->assertJsonPath('data.phone', '0911222333');

        // Second address set as default unsets first
        $a2 = $this->withHeaders($headers)->postJson('/api/addresses', [
            'recipient_name' => 'B',
            'phone' => '0911222444',
            'address' => '456 Street',
            'is_default' => true,
        ])->assertCreated()->assertJsonPath('data.is_default', true);

        $this->assertSame(1, Address::where('user_id', $this->customer->id)->where('is_default', true)->count());

        // IDOR check
        $otherHeaders = $this->authHeaders($this->otherCustomer);
        $this->withHeaders($otherHeaders)->deleteJson('/api/addresses/' . $a2->json('data.id'))->assertNotFound();

        // Deleting default promotes remaining address
        $this->app['auth']->forgetGuards();
        $this->withHeaders($headers)->deleteJson('/api/addresses/' . $a2->json('data.id'))->assertOk();
        $this->assertTrue(Address::find($a1->json('data.id'))->is_default);
    }

    public function test_checkout_preview_price_change_409_order_creation_and_idempotency(): void
    {
        $headers = $this->authHeaders($this->customer);

        $addr = $this->withHeaders($headers)->postJson('/api/addresses', [
            'recipient_name' => 'Customer A',
            'phone' => '0911111111',
            'address' => '789 Nguyen Van Cu',
        ])->json('data.id');

        // Add 2 cups size M (35k) + 1 black pearl (8k) = 43k/cup => subtotal 86k + 15k ship = 101k
        $this->withHeaders($headers)->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'size_id' => $this->sizeM->id,
            'quantity' => 2,
            'sugar_level' => 70,
            'ice_level' => 100,
            'toppings' => [['topping_id' => $this->tBlack->id, 'quantity' => 1]],
        ])->assertCreated();

        $preview = $this->withHeaders($headers)->postJson('/api/checkout/preview', [
            'delivery_method' => 'delivery',
            'address_id' => $addr,
            'payment_method' => 'banking',
            'note' => 'Call me',
        ])->assertOk()
            ->assertJsonPath('data.subtotal', 86000)
            ->assertJsonPath('data.delivery_fee', 15000)
            ->assertJsonPath('data.total_amount', 101000)
            ->assertJsonPath('data.can_place_order', true);

        $token = $preview->json('data.checkout_token');

        // Simulate price change after preview => MUST return 409
        ProductSize::where('product_id', $this->product->id)->where('size_id', $this->sizeM->id)->update(['price' => 40000]);

        $this->withHeaders(array_merge($headers, ['Idempotency-Key' => 'idem-key-1']))
            ->postJson('/api/orders', [
                'delivery_method' => 'delivery',
                'address_id' => $addr,
                'payment_method' => 'banking',
                'note' => 'Call me',
                'expected_total_amount' => 101000,
                'checkout_token' => $token,
            ])->assertStatus(409);

        // Fresh preview with new price (40k + 8k = 48k/cup * 2 = 96k + 15k = 111k)
        $preview2 = $this->withHeaders($headers)->postJson('/api/checkout/preview', [
            'delivery_method' => 'delivery',
            'address_id' => $addr,
            'payment_method' => 'banking',
            'note' => 'Call me',
        ])->assertOk()->assertJsonPath('data.total_amount', 111000);

        $orderPayload = [
            'delivery_method' => 'delivery',
            'address_id' => $addr,
            'payment_method' => 'banking',
            'note' => 'Call me',
            'expected_total_amount' => 111000,
            'checkout_token' => $preview2->json('data.checkout_token'),
        ];

        $orderRes = $this->withHeaders(array_merge($headers, ['Idempotency-Key' => 'idem-key-2']))
            ->postJson('/api/orders', $orderPayload)
            ->assertCreated()
            ->assertJsonPath('data.order_status', 'pending')
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.subtotal', 96000)
            ->assertJsonPath('data.delivery_fee', 15000)
            ->assertJsonPath('data.total_amount', 111000)
            ->assertJsonPath('data.items.0.unit_price', 40000)
            ->assertJsonPath('data.items.0.subtotal', 96000)
            ->assertJsonPath('data.items.0.toppings.0.unit_price', 8000);

        $orderId = $orderRes->json('data.id');
        $this->assertSame(1, Order::count());
        $this->assertSame(1, Payment::count());

        // Cart is now empty
        $this->withHeaders($headers)->getJson('/api/cart')->assertOk()->assertJsonCount(0, 'data.items');

        // Retry with SAME Idempotency-Key returns same order, no duplicate
        $retry = $this->withHeaders(array_merge($headers, ['Idempotency-Key' => 'idem-key-2']))
            ->postJson('/api/orders', $orderPayload)
            ->assertCreated()
            ->assertJsonPath('data.id', $orderId);
        $this->assertSame(1, Order::count());

        // Reuse SAME Idempotency-Key with DIFFERENT payload returns 409
        $diffPayload = $orderPayload;
        $diffPayload['note'] = 'Different note';
        $this->withHeaders(array_merge($headers, ['Idempotency-Key' => 'idem-key-2']))
            ->postJson('/api/orders', $diffPayload)
            ->assertStatus(409);
    }

    public function test_customer_cancel_and_admin_banking_payment_guards(): void
    {
        $headers = $this->authHeaders($this->customer);
        $this->withHeaders($headers)->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'size_id' => $this->sizeM->id,
            'quantity' => 1,
        ])->assertCreated();

        $preview = $this->withHeaders($headers)->postJson('/api/checkout/preview', [
            'delivery_method' => 'pickup',
            'payment_method' => 'banking',
        ])->assertOk();

        $orderRes = $this->withHeaders(array_merge($headers, ['Idempotency-Key' => 'bank-1']))
            ->postJson('/api/orders', [
                'delivery_method' => 'pickup',
                'payment_method' => 'banking',
                'expected_total_amount' => $preview->json('data.total_amount'),
                'checkout_token' => $preview->json('data.checkout_token'),
            ])->assertCreated();

        $order = Order::find($orderRes->json('data.id'));

        // Admin CANNOT confirm unpaid banking order
        $this->actingAs($this->admin)->patch(route('admin.orders.updateStatus', $order), [
            'order_status' => 'confirmed',
        ])->assertSessionHas('error');
        $this->assertSame('pending', $order->fresh()->order_status);

        // Admin marks banking payment paid AND confirms order => syncs payments table
        $this->actingAs($this->admin)->patch(route('admin.orders.updateStatus', $order), [
            'order_status' => 'confirmed',
            'payment_status' => 'paid',
            'transaction_code' => 'VCB-99999',
        ])->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('confirmed', $order->order_status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('paid', $order->payment->payment_status);
        $this->assertSame('VCB-99999', $order->payment->transaction_code);
        $this->assertNotNull($order->payment->paid_at);

        // Customer CANNOT cancel confirmed/paid order
        $this->app['auth']->forgetGuards();
        $this->withHeaders($headers)->patchJson("/api/orders/{$order->id}/cancel")
            ->assertStatus(409);

        // Create a second pending unpaid order -> customer CAN cancel it
        $this->withHeaders($headers)->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'size_id' => $this->sizeM->id,
            'quantity' => 1,
        ])->assertCreated();
        $p2 = $this->withHeaders($headers)->postJson('/api/checkout/preview', [
            'delivery_method' => 'pickup',
            'payment_method' => 'cash',
        ])->assertOk();
        $o2 = $this->withHeaders(array_merge($headers, ['Idempotency-Key' => 'cash-1']))
            ->postJson('/api/orders', [
                'delivery_method' => 'pickup',
                'payment_method' => 'cash',
                'expected_total_amount' => $p2->json('data.total_amount'),
                'checkout_token' => $p2->json('data.checkout_token'),
            ])->assertCreated()->json('data.id');

        $this->withHeaders($headers)->patchJson("/api/orders/{$o2}/cancel", ['reason' => 'Đổi ý'])
            ->assertOk()
            ->assertJsonPath('data.order_status', 'cancelled')
            ->assertJsonPath('data.payment_status', 'unpaid');
    }

    public function test_admin_cannot_assign_inactive_delivery_staff_and_barista_cannot_confirm_payment(): void
    {
        $inactiveShipper = User::create([
            'name' => 'Locked Shipper',
            'email' => 'locked-ship@test.local',
            'phone' => '0900000099',
            'password' => 'password123',
            'role_id' => $this->deliveryRole->id,
            'status' => 'inactive',
        ]);

        $order = Order::create([
            'user_id' => $this->customer->id,
            'order_code' => 'HC-TEST-ASSIGN',
            'delivery_method' => 'delivery',
            'delivery_address' => '123 St',
            'receiver_name' => 'A',
            'receiver_phone' => '0911111111',
            'subtotal' => 35000,
            'delivery_fee' => 15000,
            'total_amount' => 50000,
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'order_status' => 'ready_for_delivery',
        ]);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'cash',
            'amount' => 50000,
            'payment_status' => 'pending',
        ]);

        // Barista cannot mark payment paid
        $this->actingAs($this->barista)->patch(route('admin.orders.updateStatus', $order), [
            'order_status' => 'ready_for_delivery',
            'payment_status' => 'paid',
        ])->assertForbidden();

        // Admin cannot assign inactive delivery_staff
        $this->actingAs($this->admin)->patch(route('admin.orders.updateStatus', $order), [
            'order_status' => 'assigned',
            'delivery_staff_id' => $inactiveShipper->id,
        ])->assertSessionHas('error');
        $this->assertNull($order->fresh()->delivery_staff_id);

        // Admin assigns active delivery_staff successfully
        $this->actingAs($this->admin)->patch(route('admin.orders.updateStatus', $order), [
            'order_status' => 'assigned',
            'delivery_staff_id' => $this->deliveryStaff->id,
        ])->assertSessionHas('success');
        $this->assertSame($this->deliveryStaff->id, $order->fresh()->delivery_staff_id);

        // Delivery staff CANNOT confirm cash payment while status is still 'assigned'
        $this->actingAs($this->deliveryStaff)->patch(route('admin.orders.updateStatus', $order), [
            'order_status' => 'delivering',
            'payment_status' => 'paid',
        ])->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        // Delivery staff moves order to 'delivering'
        $this->actingAs($this->deliveryStaff)->patch(route('admin.orders.updateStatus', $order), [
            'order_status' => 'delivering',
        ])->assertSessionHas('success');
        $this->assertSame('delivering', $order->fresh()->order_status);

        // Delivery staff CANNOT mark cash paid when marking 'delivery_failed'
        $this->actingAs($this->deliveryStaff)->patch(route('admin.orders.updateStatus', $order), [
            'order_status' => 'delivery_failed',
            'payment_status' => 'paid',
        ])->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        // Delivery staff CAN confirm cash paid while 'delivering' and transition to 'completed'
        $this->actingAs($this->deliveryStaff)->patch(route('admin.orders.updateStatus', $order), [
            'order_status' => 'completed',
            'payment_status' => 'paid',
        ])->assertSessionHas('success');
        $this->assertSame('completed', $order->fresh()->order_status);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('paid', $order->fresh()->payment->payment_status);
    }
}
