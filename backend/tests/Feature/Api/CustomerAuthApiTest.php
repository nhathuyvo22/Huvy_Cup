<?php

namespace Tests\Feature\Api;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class CustomerAuthApiTest extends TestCase
{
    private Role $adminRole;
    private Role $baristaRole;
    private Role $deliveryRole;
    private Role $customerRole;

    protected function setUp(): void
    {
        parent::setUp();

        // Guardrail: strictly in-memory SQLite, never touch real MySQL.
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        RateLimiter::clear('api-login:customer@huvycup.test|127.0.0.1');
        RateLimiter::clear('api-login:admin@huvycup.test|127.0.0.1');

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
    }

    private function makeUser(Role $role, string $email, ?string $phone = null, string $status = 'active', string $password = 'password123'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'phone' => $phone,
            'password' => $password,
            'role_id' => $role->id,
            'status' => $status,
        ]);
    }

    public function test_customer_can_register_and_receives_bearer_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => '  Tran Minh Anh  ',
            'email' => '  MINHANH@HUVYCUP.TEST ',
            'phone' => '+84 912-345-678',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.name', 'Tran Minh Anh')
            ->assertJsonPath('data.user.email', 'minhanh@huvycup.test')
            ->assertJsonPath('data.user.phone', '0912345678')
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonPath('data.user.status', 'active')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token');

        $this->assertNotEmpty($response->json('data.token'));

        $user = User::where('email', 'minhanh@huvycup.test')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('secret1234', $user->password));
        $this->assertSame($this->customerRole->id, $user->role_id);
    }

    public function test_register_ignores_client_supplied_role_and_status(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Attacker',
            'email' => 'attacker@huvycup.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'role_id' => $this->adminRole->id,
            'role' => 'admin',
            'status' => 'inactive',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonPath('data.user.status', 'active');

        $user = User::where('email', 'attacker@huvycup.test')->first();
        $this->assertSame($this->customerRole->id, $user->role_id);
        $this->assertSame('active', $user->status);
    }

    public function test_register_rejects_duplicate_email_phone_and_invalid_password(): void
    {
        $this->makeUser($this->customerRole, 'dup@huvycup.test', '0911111111');

        $this->postJson('/api/register', [
            'name' => 'Dup Email',
            'email' => 'DUP@HUVYCUP.TEST',
            'phone' => '0922222222',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

        $this->postJson('/api/register', [
            'name' => 'Dup Phone',
            'email' => 'new@huvycup.test',
            'phone' => '+84911111111',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertUnprocessable()->assertJsonValidationErrors(['phone']);

        $this->postJson('/api/register', [
            'name' => 'Short Pass',
            'email' => 'short@huvycup.test',
            'password' => '12345',
            'password_confirmation' => '12345',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->postJson('/api/register', [
            'name' => 'Mismatch',
            'email' => 'mismatch@huvycup.test',
            'password' => 'secret1234',
            'password_confirmation' => 'other1234',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    public function test_customer_can_login_fetch_profile_and_logout(): void
    {
        $customer = $this->makeUser($this->customerRole, 'customer@huvycup.test', '0911111111');

        $login = $this->postJson('/api/login', [
            'email' => 'CUSTOMER@HUVYCUP.TEST',
            'password' => 'password123',
            'device_name' => 'iPhone 15',
        ]);

        $login->assertOk()
            ->assertJsonPath('data.user.id', $customer->id)
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonPath('data.token_type', 'Bearer');

        $token = $login->json('data.token');

        // Access /api/user with Bearer token
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.email', $customer->email)
            ->assertJsonMissingPath('data.password');

        // Logout revokes only current token
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_login_rejects_wrong_password_inactive_and_staff_accounts(): void
    {
        $this->makeUser($this->customerRole, 'customer@huvycup.test', '0911111111', 'active');
        $this->makeUser($this->customerRole, 'locked@huvycup.test', '0922222222', 'inactive');
        $this->makeUser($this->adminRole, 'admin@huvycup.test', '0933333333', 'active');
        $this->makeUser($this->baristaRole, 'barista@huvycup.test', '0944444444', 'active');
        $this->makeUser($this->deliveryRole, 'staff@huvycup.test', '0955555555', 'active');

        $this->postJson('/api/login', [
            'email' => 'customer@huvycup.test',
            'password' => 'wrongpassword',
        ])->assertUnauthorized();

        $this->postJson('/api/login', [
            'email' => 'locked@huvycup.test',
            'password' => 'password123',
        ])->assertForbidden();

        foreach (['admin@huvycup.test', 'barista@huvycup.test', 'staff@huvycup.test'] as $staffEmail) {
            $this->postJson('/api/login', [
                'email' => $staffEmail,
                'password' => 'password123',
            ])->assertForbidden();
        }
    }

    public function test_protected_endpoint_requires_token_and_revokes_locked_user_token(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();

        $customer = $this->makeUser($this->customerRole, 'customer@huvycup.test', '0911111111');
        $token = $customer->createToken('mobile')->plainTextToken;

        // Lock user mid-flight
        $customer->update(['status' => 'inactive']);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/user')
            ->assertForbidden();

        $this->assertSame(0, $customer->tokens()->count());
    }

    public function test_staff_token_cannot_access_customer_protected_endpoints(): void
    {
        $admin = $this->makeUser($this->adminRole, 'admin@huvycup.test', '0933333333');
        $token = $admin->createToken('admin-test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/user')
            ->assertForbidden();
    }

    public function test_login_rate_limiting_blocks_after_5_failed_attempts(): void
    {
        $this->makeUser($this->customerRole, 'customer@huvycup.test', '0911111111');

        for ($i = 0; $i < 5; $i++) {
            $email = $i % 2 === 0 ? 'customer@huvycup.test' : 'CUSTOMER@HUVYCUP.TEST';
            $this->postJson('/api/login', [
                'email' => $email,
                'password' => 'wrongpassword',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/login', [
            'email' => '  Customer@HuvyCup.test ',
            'password' => 'password123',
        ])->assertStatus(429)
            ->assertJsonStructure(['message', 'retry_after']);

        $this->travel(61)->seconds();

        $this->postJson('/api/login', [
            'email' => 'customer@huvycup.test',
            'password' => 'password123',
        ])->assertOk();
    }
}
