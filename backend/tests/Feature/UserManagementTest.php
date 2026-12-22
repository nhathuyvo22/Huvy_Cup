<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    private Role $adminRole;
    private Role $baristaRole;
    private Role $deliveryRole;
    private Role $customerRole;
    private Role $invalidRole;

    protected function setUp(): void
    {
        parent::setUp();

        // Guardrail: strictly in-memory SQLite, never touch real MySQL.
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $this->setUpMinimalSchema();

        $this->adminRole = Role::create(['name' => 'admin', 'description' => 'Admin']);
        $this->baristaRole = Role::create(['name' => 'barista', 'description' => 'Barista']);
        $this->deliveryRole = Role::create(['name' => 'delivery_staff', 'description' => 'Delivery Staff']);
        $this->customerRole = Role::create(['name' => 'customer', 'description' => 'Customer']);
        $this->invalidRole = Role::create(['name' => 'super_hacker', 'description' => 'Disallowed']);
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
            $table->foreignId('role_id')->nullable()->constrained('roles')->restrictOnDelete();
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

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('recipient_name');
            $table->string('phone');
            $table->string('label')->nullable();
            $table->text('address');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('delivery_staff_id')->nullable()->constrained('users')->restrictOnDelete();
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

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('old_status')->nullable();
            $table->string('new_status');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    private function makeUser(?Role $role, string $email, ?string $phone = null, string $status = 'active', string $password = 'password123'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'phone' => $phone,
            'password' => $password,
            'role_id' => $role?->id,
            'status' => $status,
        ]);
    }

    private function makeOrder(User $customer, ?User $deliveryStaff = null, string $code = 'HC-TEST-1'): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'delivery_staff_id' => $deliveryStaff?->id,
            'order_code' => $code,
            'delivery_method' => 'delivery',
            'subtotal' => 30000,
            'delivery_fee' => 15000,
            'total_amount' => 45000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);
    }

    // --- A. Tạo tài khoản ---

    public function test_admin_can_create_user_with_valid_data_and_normalizes_email_and_phone(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => '  Nguyen Van A  ',
            'email' => '  NEWUSER@HUVYCUP.TEST ',
            'phone' => '+84 912-345-678',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $created = User::where('email', 'newuser@huvycup.test')->first();
        $this->assertNotNull($created);
        $this->assertSame('Nguyen Van A', $created->name);
        $this->assertSame('0912345678', $created->phone);
        $this->assertTrue(Hash::check('secret1234', $created->password));
        $this->assertNotSame('secret1234', $created->password);
    }

    public function test_store_rejects_duplicate_email_and_phone(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');
        $this->makeUser($this->customerRole, 'dup@huvycup.test', '0911111111');

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Dup Email',
            'email' => 'DUP@HUVYCUP.TEST',
            'phone' => '0922222222',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertSessionHasErrors(['email']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Dup Phone',
            'email' => 'new@huvycup.test',
            'phone' => '+84911111111',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertSessionHasErrors(['phone']);
    }

    public function test_store_accepts_null_phone_and_rejects_invalid_role_and_weak_password(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'No Phone',
            'email' => 'nophone@huvycup.test',
            'phone' => '   ',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertNull(User::where('email', 'nophone@huvycup.test')->first()->phone);

        // Non-existent role
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Bad Role',
            'email' => 'bad1@huvycup.test',
            'role_id' => 99999,
            'status' => 'active',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertSessionHasErrors(['role_id']);

        // Disallowed role
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Bad Role 2',
            'email' => 'bad2@huvycup.test',
            'role_id' => $this->invalidRole->id,
            'status' => 'active',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertSessionHasErrors(['role_id']);

        // Short password
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Short',
            'email' => 'short@huvycup.test',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])->assertSessionHasErrors(['password']);

        // Mismatched confirmation
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Mismatch',
            'email' => 'mismatch@huvycup.test',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
            'password' => 'secret1234',
            'password_confirmation' => 'different1234',
        ])->assertSessionHasErrors(['password']);
    }

    // --- B. Cập nhật tài khoản ---

    public function test_update_valid_and_keeps_own_email_phone_and_blank_password(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');
        $user = $this->makeUser($this->customerRole, 'cust@huvycup.test', '0911111111');
        $oldHash = $user->password;

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Updated Name',
            'email' => 'cust@huvycup.test',
            'phone' => '0911111111',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame('Updated Name', $user->name);
        $this->assertSame($oldHash, $user->password);
    }

    public function test_update_rejects_other_users_email_or_phone(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');
        $userA = $this->makeUser($this->customerRole, 'a@huvycup.test', '0911111111');
        $userB = $this->makeUser($this->customerRole, 'b@huvycup.test', '0922222222');

        $this->actingAs($admin)->put(route('admin.users.update', $userB), [
            'name' => 'User B',
            'email' => $userA->email,
            'phone' => $userA->phone,
            'role_id' => $this->customerRole->id,
            'status' => 'active',
        ])->assertSessionHasErrors(['email', 'phone']);
    }

    public function test_admin_can_edit_own_profile_but_cannot_self_demote_or_self_lock(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');
        $this->makeUser($this->adminRole, 'admin2@huvycup.test', '0900000002');
        $oldRemember = 'old-remember-token-value';
        $admin->forceFill(['remember_token' => $oldRemember])->save();

        // Update own profile & password rotates remember_token
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => 'Admin Updated',
            'email' => $admin->email,
            'phone' => $admin->phone,
            'role_id' => $this->adminRole->id,
            'status' => 'active',
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
        ])->assertRedirect(route('admin.users.index'));
        $admin->refresh();
        $this->assertSame('Admin Updated', $admin->name);
        $this->assertTrue(Hash::check('newpass1234', $admin->password));
        $this->assertNotSame($oldRemember, $admin->remember_token);

        // Self role change rejected with NO partial update
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => 'Should Not Change',
            'email' => $admin->email,
            'phone' => $admin->phone,
            'role_id' => $this->customerRole->id,
            'status' => 'active',
        ])->assertSessionHas('error', 'Bạn không thể tự thay đổi vai trò của mình.');
        $this->assertSame('Admin Updated', $admin->fresh()->name);
        $this->assertSame($this->adminRole->id, $admin->fresh()->role_id);

        // Self lock rejected with NO partial update
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => 'Should Not Change 2',
            'email' => $admin->email,
            'phone' => $admin->phone,
            'role_id' => $this->adminRole->id,
            'status' => 'inactive',
        ])->assertSessionHas('error', 'Bạn không thể tự khóa tài khoản của mình.');
        $this->assertSame('Admin Updated', $admin->fresh()->name);
        $this->assertSame('active', $admin->fresh()->status);
    }

    // --- C. Khóa và mở khóa tài khoản ---

    public function test_lock_and_unlock_preserves_id_and_all_business_data(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');
        $otherAdmin = $this->makeUser($this->adminRole, 'admin2@huvycup.test', '0900000002');
        $customer = $this->makeUser($this->customerRole, 'cust@huvycup.test', '0911111111');
        $barista = $this->makeUser($this->baristaRole, 'barista@huvycup.test', '0922222222');
        $staff = $this->makeUser($this->deliveryRole, 'staff@huvycup.test', '0933333333');

        $order = $this->makeOrder($customer, $staff, 'HC-LOCK-1');
        Cart::create(['user_id' => $customer->id]);
        Address::create([
            'user_id' => $customer->id,
            'recipient_name' => 'Customer',
            'phone' => '0911111111',
            'address' => '123 Street',
            'is_default' => true,
        ]);
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'user_id' => $barista->id,
            'old_status' => 'pending',
            'new_status' => 'preparing',
        ]);

        // Lock customer, barista, delivery_staff, and other admin
        foreach ([$customer, $barista, $staff, $otherAdmin] as $target) {
            $oldId = $target->id;
            $this->actingAs($admin)->put(route('admin.users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'phone' => $target->phone,
                'role_id' => $target->role_id,
                'status' => 'inactive',
            ])->assertRedirect(route('admin.users.index'));
            $this->assertSame($oldId, $target->fresh()->id);
            $this->assertSame('inactive', $target->fresh()->status);
        }

        // All business data preserved
        $this->assertSame(1, Order::where('user_id', $customer->id)->count());
        $this->assertSame(1, Order::where('delivery_staff_id', $staff->id)->count());
        $this->assertSame(1, Cart::where('user_id', $customer->id)->count());
        $this->assertSame(1, Address::where('user_id', $customer->id)->count());
        $this->assertSame(1, OrderStatusHistory::where('user_id', $barista->id)->count());

        // Locked barista cannot login to CMS
        $this->post(route('admin.logout'));
        $this->post(route('admin.login.submit'), [
            'email' => $barista->email,
            'password' => 'password123',
        ])->assertSessionHas('error');
        $this->assertGuest();

        // Admin unlocks barista -> can login again
        $this->actingAs($admin)->put(route('admin.users.update', $barista), [
            'name' => $barista->name,
            'email' => $barista->email,
            'phone' => $barista->phone,
            'role_id' => $barista->role_id,
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'));
        $this->post(route('admin.logout'));
        $this->post(route('admin.login.submit'), [
            'email' => $barista->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.orders.index'));
        $this->assertAuthenticatedAs($barista);
    }

    public function test_locked_staff_with_active_session_is_rejected_on_next_request(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');
        $barista = $this->makeUser($this->baristaRole, 'barista@huvycup.test', '0922222222');

        $this->actingAs($barista)->get('/admin/orders')->assertOk();

        // Lock barista via Admin controller
        $this->actingAs($admin)->put(route('admin.users.update', $barista), [
            'name' => $barista->name,
            'email' => $barista->email,
            'phone' => $barista->phone,
            'role_id' => $barista->role_id,
            'status' => 'inactive',
        ])->assertRedirect(route('admin.users.index'));

        // Next request as locked barista is rejected by AuthMiddleware
        $this->actingAs($barista->fresh())->get('/admin/orders')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    // --- D. Loại bỏ chức năng xóa ---

    public function test_delete_route_does_not_exist_and_index_has_no_delete_button(): void
    {
        $this->assertFalse(Route::has('admin.users.destroy'));

        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');
        $barista = $this->makeUser($this->baristaRole, 'barista@huvycup.test', '0922222222');
        $staff = $this->makeUser($this->deliveryRole, 'staff@huvycup.test', '0933333333');
        $customer = $this->makeUser($this->customerRole, 'cust@huvycup.test', '0944444444');

        // Index renders cleanly with NO delete form/button
        $indexResponse = $this->actingAs($admin)->get('/admin/users');
        $indexResponse->assertOk();
        $indexResponse->assertDontSee('name="_method" value="DELETE"', false);
        $indexResponse->assertDontSee('bi-trash', false);

        // DELETE requests from all roles and guest must not delete the user (405 Method Not Allowed)
        foreach ([$admin, $barista, $staff, $customer] as $actor) {
            $res = $this->actingAs($actor)->delete("/admin/users/{$customer->id}");
            $this->assertTrue(in_array($res->status(), [404, 405], true), "Unexpected status {$res->status()}");
            $this->assertNotNull(User::find($customer->id));
        }

        // Properly clear authentication before testing Guest DELETE
        $this->app['auth']->guard('web')->logout();
        $this->assertGuest();

        $guestRes = $this->delete("/admin/users/{$customer->id}");
        $this->assertTrue(in_array($guestRes->status(), [404, 405], true));
        $this->assertNotNull(User::find($customer->id));
    }

    // --- E. Sanctum Token ---

    public function test_sanctum_token_revocation_rules(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');
        $user = $this->makeUser($this->customerRole, 'tok@huvycup.test', '0911111111');
        $token = $user->createToken('mobile-1');

        // Name/phone update must NOT revoke token
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Name Updated',
            'email' => $user->email,
            'phone' => '0999888777',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame(1, $user->tokens()->count());

        // Validation failure must NOT revoke token
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Bad',
            'email' => 'not-an-email',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
        ])->assertSessionHasErrors(['email']);
        $this->assertSame(1, $user->tokens()->count());

        // Locking revokes token
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Name Updated',
            'email' => $user->email,
            'phone' => '0999888777',
            'role_id' => $this->customerRole->id,
            'status' => 'inactive',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame(0, $user->tokens()->count());

        // Unlocking does NOT create new token or restore old token
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Name Updated',
            'email' => $user->email,
            'phone' => '0999888777',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertNull(\Laravel\Sanctum\PersonalAccessToken::find($token->accessToken->id));

        // Role change revokes token
        $user->createToken('mobile-2');
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Name Updated',
            'email' => $user->email,
            'phone' => '0999888777',
            'role_id' => $this->baristaRole->id,
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame(0, $user->tokens()->count());

        // Password change revokes token
        $user->createToken('mobile-3');
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Name Updated',
            'email' => $user->email,
            'phone' => '0999888777',
            'role_id' => $this->baristaRole->id,
            'status' => 'active',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame(0, $user->tokens()->count());
    }

    // --- F. Authorization ---

    public function test_non_admin_and_guest_cannot_manage_users(): void
    {
        $target = $this->makeUser($this->customerRole, 'target@huvycup.test', '0911111111');
        $barista = $this->makeUser($this->baristaRole, 'barista@huvycup.test', '0922222222');
        $staff = $this->makeUser($this->deliveryRole, 'staff@huvycup.test', '0933333333');
        $customer = $this->makeUser($this->customerRole, 'cust@huvycup.test', '0944444444');

        // Guest redirected to login
        $this->get('/admin/users')->assertRedirect(route('admin.login'));
        $this->post('/admin/users', [])->assertRedirect(route('admin.login'));
        $this->put("/admin/users/{$target->id}", [])->assertRedirect(route('admin.login'));
        $this->patch("/admin/users/{$target->id}", [])->assertRedirect(route('admin.login'));

        // Barista & Delivery Staff get 403
        foreach ([$barista, $staff] as $roleUser) {
            $this->actingAs($roleUser)->get('/admin/users')->assertForbidden();
            $this->actingAs($roleUser)->get('/admin/users/create')->assertForbidden();
            $this->actingAs($roleUser)->post('/admin/users', [])->assertForbidden();
            $this->actingAs($roleUser)->get("/admin/users/{$target->id}/edit")->assertForbidden();
            $this->actingAs($roleUser)->put("/admin/users/{$target->id}", [])->assertForbidden();
            $this->actingAs($roleUser)->patch("/admin/users/{$target->id}", [])->assertForbidden();
        }

        // Customer rejected by AuthMiddleware
        $this->actingAs($customer)->get('/admin/users')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    // --- G. Remember Token, Real Password Change & Database Session Revocation (Final Patch) ---

    public function test_remember_token_revocation_rules(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');
        $user = $this->makeUser($this->customerRole, 'rem@huvycup.test', '0911111111');
        $initialToken = 'initial-remember-token-123456';
        $user->forceFill(['remember_token' => $initialToken])->save();

        // 1. Normal info update must NOT change remember_token
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Renamed User',
            'email' => $user->email,
            'phone' => '0988777666',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame($initialToken, $user->fresh()->remember_token);

        // 2. Failed validation must NOT change remember_token
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Bad',
            'email' => 'not-an-email',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
        ])->assertSessionHasErrors(['email']);
        $this->assertSame($initialToken, $user->fresh()->remember_token);

        // 3. Re-entering current password must NOT change remember_token or password hash
        $oldHash = $user->fresh()->password;
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Renamed User',
            'email' => $user->email,
            'phone' => '0988777666',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame($initialToken, $user->fresh()->remember_token);
        $this->assertSame($oldHash, $user->fresh()->password);

        // 4. Locking account MUST rotate remember_token
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Renamed User',
            'email' => $user->email,
            'phone' => '0988777666',
            'role_id' => $this->customerRole->id,
            'status' => 'inactive',
        ])->assertRedirect(route('admin.users.index'));
        $afterLockToken = $user->fresh()->remember_token;
        $this->assertNotSame($initialToken, $afterLockToken);
        $this->assertNotEmpty($afterLockToken);

        // 5. Unlocking must NOT restore the old remember_token
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Renamed User',
            'email' => $user->email,
            'phone' => '0988777666',
            'role_id' => $this->customerRole->id,
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertNotSame($initialToken, $user->fresh()->remember_token);
        $this->assertSame($afterLockToken, $user->fresh()->remember_token);

        // 6. Changing role MUST rotate remember_token
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Renamed User',
            'email' => $user->email,
            'phone' => '0988777666',
            'role_id' => $this->baristaRole->id,
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'));
        $afterRoleToken = $user->fresh()->remember_token;
        $this->assertNotSame($afterLockToken, $afterRoleToken);

        // 7. Changing password to a different value MUST rotate remember_token
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Renamed User',
            'email' => $user->email,
            'phone' => '0988777666',
            'role_id' => $this->baristaRole->id,
            'status' => 'active',
            'password' => 'brandnewpass123',
            'password_confirmation' => 'brandnewpass123',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertNotSame($afterRoleToken, $user->fresh()->remember_token);
    }

    public function test_reentering_current_password_does_not_revoke_sanctum_token(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');
        $user = $this->makeUser($this->customerRole, 'samepw@huvycup.test', '0911111111');
        $user->createToken('mobile-keep');
        $oldHash = $user->password;

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role_id' => $this->customerRole->id,
            'status' => 'active',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame(1, $user->tokens()->count());
        $this->assertSame($oldHash, $user->fresh()->password);
    }

    public function test_database_session_revocation_rules(): void
    {
        config(['session.driver' => 'database', 'session.table' => 'sessions']);

        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0900000001');
        $target = $this->makeUser($this->baristaRole, 'barista@huvycup.test', '0922222222');
        $unrelated = $this->makeUser($this->customerRole, 'other@huvycup.test', '0933333333');

        $insertSession = function (string $id, int $userId): void {
            \Illuminate\Support\Facades\DB::table('sessions')->insert([
                'id' => $id,
                'user_id' => $userId,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'phpunit',
                'payload' => base64_encode('test'),
                'last_activity' => time(),
            ]);
        };

        $insertSession('sess-unrelated', $unrelated->id);

        // 1. Normal info update must NOT delete target session
        $insertSession('sess-target-1', $target->id);
        $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => 'Barista Updated',
            'email' => $target->email,
            'phone' => $target->phone,
            'role_id' => $this->baristaRole->id,
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertTrue(\Illuminate\Support\Facades\DB::table('sessions')->where('id', 'sess-target-1')->exists());
        $this->assertTrue(\Illuminate\Support\Facades\DB::table('sessions')->where('id', 'sess-unrelated')->exists());

        // 2. Failed request must NOT delete target session
        $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => 'Barista Updated',
            'email' => 'invalid-email',
            'role_id' => $this->baristaRole->id,
            'status' => 'active',
        ])->assertSessionHasErrors(['email']);
        $this->assertTrue(\Illuminate\Support\Facades\DB::table('sessions')->where('id', 'sess-target-1')->exists());

        // 3. Re-entering current password must NOT delete target session
        $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => 'Barista Updated',
            'email' => $target->email,
            'phone' => $target->phone,
            'role_id' => $this->baristaRole->id,
            'status' => 'active',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertTrue(\Illuminate\Support\Facades\DB::table('sessions')->where('id', 'sess-target-1')->exists());

        // 4. Locking target MUST delete target session (and leave unrelated intact)
        $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => 'Barista Updated',
            'email' => $target->email,
            'phone' => $target->phone,
            'role_id' => $this->baristaRole->id,
            'status' => 'inactive',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertFalse(\Illuminate\Support\Facades\DB::table('sessions')->where('id', 'sess-target-1')->exists());
        $this->assertTrue(\Illuminate\Support\Facades\DB::table('sessions')->where('id', 'sess-unrelated')->exists());

        // 5. Role change MUST delete target session
        $insertSession('sess-target-2', $target->id);
        $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => 'Barista Updated',
            'email' => $target->email,
            'phone' => $target->phone,
            'role_id' => $this->deliveryRole->id,
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertFalse(\Illuminate\Support\Facades\DB::table('sessions')->where('id', 'sess-target-2')->exists());
        $this->assertTrue(\Illuminate\Support\Facades\DB::table('sessions')->where('id', 'sess-unrelated')->exists());

        // 6. Real password change MUST delete target session
        $insertSession('sess-target-3', $target->id);
        $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => 'Barista Updated',
            'email' => $target->email,
            'phone' => $target->phone,
            'role_id' => $this->deliveryRole->id,
            'status' => 'active',
            'password' => 'differentpass123',
            'password_confirmation' => 'differentpass123',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertFalse(\Illuminate\Support\Facades\DB::table('sessions')->where('id', 'sess-target-3')->exists());
        $this->assertTrue(\Illuminate\Support\Facades\DB::table('sessions')->where('id', 'sess-unrelated')->exists());

        // 7. Admin changing own password keeps current session and deletes other sessions of admin
        $insertSession('sess-admin-other', $admin->id);
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'phone' => $admin->phone,
            'role_id' => $this->adminRole->id,
            'status' => 'active',
            'password' => 'adminnewpass123',
            'password_confirmation' => 'adminnewpass123',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertFalse(\Illuminate\Support\Facades\DB::table('sessions')->where('id', 'sess-admin-other')->exists());
        $this->assertAuthenticatedAs($admin);
    }
}
