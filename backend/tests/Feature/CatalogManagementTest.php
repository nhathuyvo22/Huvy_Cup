<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Role;
use App\Models\Size;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create([
            'name' => 'admin',
            'description' => 'Administrator',
        ]);

        $this->admin = User::create([
            'name' => 'Catalog Admin',
            'email' => 'catalog-admin@example.test',
            'password' => 'password123',
            'role_id' => $role->id,
            'status' => 'active',
        ]);
    }

    public function test_category_name_must_be_unique(): void
    {
        Category::create(['name' => 'Milk Tea', 'status' => 'active']);

        $this->actingAs($this->admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => 'Milk Tea',
                'description' => null,
                'status' => 'active',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $category = Category::create(['name' => 'Tea', 'status' => 'active']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Oolong',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_size_in_use_by_product_cannot_be_deleted(): void
    {
        $category = Category::create(['name' => 'Tea', 'status' => 'active']);
        $size = Size::create(['name' => 'M']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Green Tea',
            'status' => 'active',
        ]);

        ProductSize::create([
            'product_id' => $product->id,
            'size_id' => $size->id,
            'price' => 30000,
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.sizes.destroy', $size))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('sizes', ['id' => $size->id]);
    }

    public function test_product_update_deactivates_removed_size_without_detaching_history(): void
    {
        $category = Category::create(['name' => 'Tea', 'status' => 'active']);
        $medium = Size::create(['name' => 'M']);
        $large = Size::create(['name' => 'L']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Milk Tea',
            'status' => 'active',
        ]);

        $kept = ProductSize::create([
            'product_id' => $product->id,
            'size_id' => $medium->id,
            'price' => 30000,
            'status' => 'active',
        ]);
        $removed = ProductSize::create([
            'product_id' => $product->id,
            'size_id' => $large->id,
            'price' => 35000,
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), [
                'category_id' => $category->id,
                'name' => 'Milk Tea Updated',
                'description' => null,
                'status' => 'active',
                'sizes' => [
                    ['size_id' => $medium->id, 'price' => 32000],
                ],
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('product_sizes', [
            'id' => $kept->id,
            'price' => 32000,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('product_sizes', [
            'id' => $removed->id,
            'status' => 'inactive',
        ]);
    }

    public function test_product_with_order_history_cannot_be_deleted(): void
    {
        $category = Category::create(['name' => 'Coffee', 'status' => 'active']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Latte',
            'status' => 'active',
        ]);

        $customerRole = Role::create(['name' => 'customer']);
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'catalog-customer@example.test',
            'password' => 'password123',
            'role_id' => $customerRole->id,
            'status' => 'active',
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'ORD-CATALOG-001',
            'delivery_method' => 'pickup',
            'subtotal' => 30000,
            'delivery_fee' => 0,
            'total_amount' => 30000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => 'Latte',
            'size_name' => 'M',
            'unit_price' => 30000,
            'quantity' => 1,
            'sugar_level' => 100,
            'ice_level' => 'normal',
            'subtotal' => 30000,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('order_items', ['product_id' => $product->id]);
    }
}
