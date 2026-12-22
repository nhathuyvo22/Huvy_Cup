<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthAndAuthorizationTest extends TestCase
{
    private Role $adminRole;
    private Role $baristaRole;
    private Role $deliveryRole;
    private Role $customerRole;

    protected function setUp(): void
    {
        parent::setUp();

        // Guardrail: ensure tests ONLY ever run on in-memory SQLite, never on MySQL.
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        RateLimiter::clear('admin@huvycup.test|127.0.0.1');
        RateLimiter::clear('customer@huvycup.test|127.0.0.1');

        $this->setUpMinimalSchema();

        $this->adminRole = Role::create(['name' => 'admin', 'description' => 'Admin']);
        $this->baristaRole = Role::create(['name' => 'barista', 'description' => 'Barista']);
        $this->deliveryRole = Role::create(['name' => 'delivery_staff', 'description' => 'Delivery Staff']);
        $this->customerRole = Role::create(['name' => 'customer', 'description' => 'Customer']);
    }

    private function setUpMinimalSchema(): void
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
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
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

        Schema::create('toppings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->string('image')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('delivery_staff_id')->nullable()->constrained('users');
            $table->string('order_code')->unique();
            $table->string('delivery_method')->default('delivery');
            $table->text('delivery_address')->nullable();
            $table->string('receiver_name')->nullable();
            $table->string('receiver_phone')->nullable();
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('delivery_fee')->default(0);
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->string('payment_method')->default('cod');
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
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedTinyInteger('sugar_level')->default(100);
            $table->string('ice_level')->default('normal');
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        $catId = \Illuminate\Support\Facades\DB::table('categories')->insertGetId([
            'name' => 'Test Category',
            'status' => 'active',
        ]);
        \Illuminate\Support\Facades\DB::table('products')->insert([
            'id' => 1,
            'category_id' => $catId,
            'name' => 'Test Product',
            'status' => 'active',
        ]);
        \Illuminate\Support\Facades\DB::table('toppings')->insert([
            'id' => 1,
            'name' => 'Test Topping',
            'price' => 5000,
            'status' => 'active',
        ]);
    }

    private function makeUser(?Role $role, string $email, string $status = 'active', string $password = 'password123'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => Hash::make($password),
            'role_id' => $role?->id,
            'status' => $status,
        ]);
    }

    // --- B. Authentication tests ---

    public function test_guest_accessing_admin_redirects_to_admin_login(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect(route('admin.login'));
    }

    public function test_admin_login_redirects_to_dashboard(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test');

        $response = $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_barista_login_redirects_to_orders_index(): void
    {
        $barista = $this->makeUser($this->baristaRole, 'barista@huvycup.test');

        $response = $this->post(route('admin.login.submit'), [
            'email' => $barista->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.orders.index'));
        $this->assertAuthenticatedAs($barista);
    }

    public function test_delivery_staff_login_redirects_to_orders_index(): void
    {
        $staff = $this->makeUser($this->deliveryRole, 'staff@huvycup.test');

        $response = $this->post(route('admin.login.submit'), [
            'email' => $staff->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.orders.index'));
        $this->assertAuthenticatedAs($staff);
    }

    public function test_customer_cannot_login_to_cms(): void
    {
        $customer = $this->makeUser($this->customerRole, 'customer@huvycup.test');

        $response = $this->post(route('admin.login.submit'), [
            'email' => $customer->email,
            'password' => 'password123',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login_to_cms(): void
    {
        $inactive = $this->makeUser($this->adminRole, 'inactive@huvycup.test', 'inactive');

        $response = $this->post(route('admin.login.submit'), [
            'email' => $inactive->email,
            'password' => 'password123',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_user_without_role_cannot_login_to_cms(): void
    {
        $noRole = $this->makeUser(null, 'norole@huvycup.test');

        $response = $this->post(route('admin.login.submit'), [
            'email' => $noRole->email,
            'password' => 'password123',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_logout_invalidates_session_and_redirects_to_login(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test');

        $this->actingAs($admin);
        $response = $this->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_show_login_handles_inactive_and_customer_without_redirect_loop(): void
    {
        $customer = $this->makeUser($this->customerRole, 'customer@huvycup.test');
        $this->actingAs($customer);
        $this->get(route('admin.login'))->assertOk();
        $this->assertGuest();

        $inactive = $this->makeUser($this->adminRole, 'inactive@huvycup.test', 'inactive');
        $this->actingAs($inactive);
        $this->get(route('admin.login'))->assertOk();
        $this->assertGuest();
    }

    // --- C. Authorization tests ---

    public function test_admin_can_access_admin_dashboard_and_users(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test');

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
    }

    public function test_barista_gets_403_on_admin_only_routes(): void
    {
        $barista = $this->makeUser($this->baristaRole, 'barista@huvycup.test');

        $this->actingAs($barista)->get('/admin/users')->assertForbidden();
        $this->actingAs($barista)->get('/admin/products')->assertForbidden();
        $this->actingAs($barista)->post('/admin/users', [])->assertForbidden();
        $this->actingAs($barista)->put('/admin/products/1', [])->assertForbidden();
        $this->actingAs($barista)->delete('/admin/categories/1')->assertForbidden();
    }

    public function test_delivery_staff_gets_403_on_admin_only_routes(): void
    {
        $staff = $this->makeUser($this->deliveryRole, 'staff@huvycup.test');

        $this->actingAs($staff)->get('/admin/categories')->assertForbidden();
        $this->actingAs($staff)->get('/admin/toppings')->assertForbidden();
        $this->actingAs($staff)->post('/admin/categories', [])->assertForbidden();
        $this->actingAs($staff)->delete('/admin/toppings/1')->assertForbidden();
    }

    public function test_barista_and_delivery_staff_can_access_orders_route(): void
    {
        $barista = $this->makeUser($this->baristaRole, 'barista@huvycup.test');
        $staff = $this->makeUser($this->deliveryRole, 'staff@huvycup.test');

        $this->actingAs($barista)->get('/admin/orders')->assertOk();
        $this->actingAs($staff)->get('/admin/orders')->assertOk();
    }

    public function test_customer_with_session_is_rejected_by_auth_middleware(): void
    {
        $customer = $this->makeUser($this->customerRole, 'customer@huvycup.test');

        $response = $this->actingAs($customer)->get('/admin/orders');

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_user_without_role_is_rejected_by_auth_middleware(): void
    {
        $noRole = $this->makeUser(null, 'norole@huvycup.test');

        $response = $this->actingAs($noRole)->get('/admin');

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_active_session_revoked_when_user_locked_or_role_changed(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test');

        $this->actingAs($admin)->get('/admin')->assertOk();

        // Lock account mid-session
        $admin->update(['status' => 'inactive']);
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest();

        // Restore active status but revoke CMS role
        $admin->update(['status' => 'active', 'role_id' => $this->customerRole->id]);
        $this->actingAs($admin->fresh())->get('/admin/orders')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    // --- D. Rate Limiting tests ---

    public function test_login_rate_limiting_blocks_after_5_failed_attempts_and_normalizes_case(): void
    {
        $this->makeUser($this->adminRole, 'admin@huvycup.test');

        for ($i = 0; $i < 5; $i++) {
            $email = $i % 2 === 0 ? 'admin@huvycup.test' : 'ADMIN@HuvyCup.test';
            $response = $this->post(route('admin.login.submit'), [
                'email' => $email,
                'password' => 'wrong-password',
            ]);
            $response->assertStatus(302);
        }

        // 6th attempt with uppercase variant must be blocked with HTTP 429
        $blocked = $this->post(route('admin.login.submit'), [
            'email' => '  Admin@HUVYCUP.TEST ',
            'password' => 'password123',
        ]);
        $blocked->assertStatus(429);
        $blocked->assertSee('giây');
        $this->assertGuest();

        // After decay window expires, user can log in and counter is cleared
        $this->travel(61)->seconds();
        $ok = $this->post(route('admin.login.submit'), [
            'email' => 'admin@huvycup.test',
            'password' => 'password123',
        ]);
        $ok->assertRedirect(route('admin.dashboard'));
        $this->assertFalse(RateLimiter::tooManyAttempts('admin@huvycup.test|127.0.0.1', 5));
    }

    public function test_remember_me_is_preserved_on_login(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test');

        $response = $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'password123',
            'remember' => 'on',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertNotNull($admin->fresh()->remember_token);
    }

    public function test_successful_login_clears_previous_failed_attempts(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test');

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('admin.login.submit'), [
                'email' => $admin->email,
                'password' => 'wrong',
            ]);
        }

        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertSame(0, RateLimiter::attempts('admin@huvycup.test|127.0.0.1'));
    }

    public function test_non_cms_role_login_increments_rate_limiter(): void
    {
        $customer = $this->makeUser($this->customerRole, 'customer@huvycup.test');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.submit'), [
                'email' => $customer->email,
                'password' => 'password123',
            ]);
        }

        $this->post(route('admin.login.submit'), [
            'email' => $customer->email,
            'password' => 'password123',
        ])->assertStatus(429);
    }
}
