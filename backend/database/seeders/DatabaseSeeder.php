<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Role;
use App\Models\Size;
use App\Models\Topping;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Chuẩn hóa 4 vai trò cũ -> mới (so sánh phân biệt hoa/thường bằng PHP ===)
            $roleMap = [
                'Admin' => 'admin',
                'Staff' => 'delivery_staff',
                'Customer' => 'customer',
            ];

            $existingRoles = Role::all();

            foreach ($roleMap as $oldName => $newName) {
                $oldRole = $existingRoles->first(fn ($role) => $role->name === $oldName);
                $newRole = $existingRoles->first(fn ($role) => $role->name === $newName);

                if ($oldRole && $newRole && $oldRole->id !== $newRole->id) {
                    User::where('role_id', $oldRole->id)->update(['role_id' => $newRole->id]);
                    $oldRole->delete();
                } elseif ($oldRole && !$newRole) {
                    $oldRole->update(['name' => $newName]);
                }
            }

            $adminRole = Role::updateOrCreate(['name' => 'admin'], ['description' => 'Quản trị viên hệ thống']);
            $baristaRole = Role::updateOrCreate(['name' => 'barista'], ['description' => 'Nhân viên pha chế']);
            $deliveryRole = Role::updateOrCreate(['name' => 'delivery_staff'], ['description' => 'Nhân viên giao hàng']);
            $customerRole = Role::updateOrCreate(['name' => 'customer'], ['description' => 'Khách hàng']);

            // 2. Users (dùng firstOrCreate để không ghi đè thông tin cá nhân, chỉ đồng bộ role_id nếu khác)
            $sampleUsers = [
                [
                    'email' => 'admin@huvycup.com',
                    'role_id' => $adminRole->id,
                    'name' => 'Huvy Admin',
                    'phone' => '0901234567',
                ],
                [
                    'email' => 'barista@huvycup.com',
                    'role_id' => $baristaRole->id,
                    'name' => 'Trần Pha Chế',
                    'phone' => '0903456789',
                ],
                [
                    'email' => 'delivery@huvycup.com',
                    'role_id' => $deliveryRole->id,
                    'name' => 'Nguyễn Văn Giao',
                    'phone' => '0904567890',
                ],
                [
                    'email' => 'khach1@gmail.com',
                    'role_id' => $customerRole->id,
                    'name' => 'Trần Minh Anh',
                    'phone' => '0911222333',
                ],
                [
                    'email' => 'khach2@gmail.com',
                    'role_id' => $customerRole->id,
                    'name' => 'Lê Bảo Ngọc',
                    'phone' => '0922333444',
                ],
            ];

            $createdUsers = [];
            foreach ($sampleUsers as $uData) {
                $user = User::firstOrCreate(
                    ['email' => $uData['email']],
                    [
                        'role_id' => $uData['role_id'],
                        'name' => $uData['name'],
                        'phone' => $uData['phone'],
                        'password' => Hash::make('password'),
                        'status' => 'active',
                    ]
                );

                if ($user->role_id !== $uData['role_id']) {
                    $user->update(['role_id' => $uData['role_id']]);
                }

                $createdUsers[$uData['email']] = $user;
            }

            $staff = $createdUsers['delivery@huvycup.com'];
            $customer1 = $createdUsers['khach1@gmail.com'];
            $customer2 = $createdUsers['khach2@gmail.com'];

            // 3. Categories
            $catTraSua = Category::firstOrCreate(['name' => 'Trà Sữa'], ['description' => 'Trà sữa truyền thống và hiện đại', 'status' => 'active']);
            $catCaPhe = Category::firstOrCreate(['name' => 'Cà Phê'], ['description' => 'Cà phê pha máy và pha phin', 'status' => 'active']);
            $catTraTraiCay = Category::firstOrCreate(['name' => 'Trà Trái Cây'], ['description' => 'Trà thanh mát kết hợp trái cây tươi', 'status' => 'active']);
            $catDaXay = Category::firstOrCreate(['name' => 'Đá Xay'], ['description' => 'Thức uống đá xay mát lạnh', 'status' => 'active']);

            // 4. Sizes
            $sizeS = Size::firstOrCreate(['name' => 'S'], ['description' => 'Size nhỏ (350ml)']);
            $sizeM = Size::firstOrCreate(['name' => 'M'], ['description' => 'Size vừa (500ml)']);
            $sizeL = Size::firstOrCreate(['name' => 'L'], ['description' => 'Size lớn (700ml)']);

            // 5. Toppings
            $tTranChauDen = Topping::firstOrCreate(['name' => 'Trân châu đen'], ['description' => 'Trân châu đường đen dẻo thơm', 'price' => 8000, 'status' => 'active']);
            $tTranChauTrang = Topping::firstOrCreate(['name' => 'Trân châu trắng'], ['description' => 'Trân châu 3Q giòn sần sật', 'price' => 10000, 'status' => 'active']);
            $tKemCheese = Topping::firstOrCreate(['name' => 'Kem Cheese'], ['description' => 'Lớp kem phô mai béo mặn', 'price' => 12000, 'status' => 'active']);
            $tThachDao = Topping::firstOrCreate(['name' => 'Thạch đào'], ['description' => 'Thạch đào giòn thanh mát', 'price' => 8000, 'status' => 'active']);
            $tPudding = Topping::firstOrCreate(['name' => 'Pudding trứng'], ['description' => 'Pudding trứng mềm mịn', 'price' => 10000, 'status' => 'active']);

            // 6. Products
            $p1 = Product::firstOrCreate(['name' => 'Trà Sữa Trân Châu Đường Đen'], [
                'category_id' => $catTraSua->id,
                'description' => 'Sữa tươi thanh trùng kết hợp trân châu đường đen nấu chậm.',
                'status' => 'active',
            ]);
            $p2 = Product::firstOrCreate(['name' => 'Trà Sữa Ô Long Kem Cheese'], [
                'category_id' => $catTraSua->id,
                'description' => 'Trà Ô Long rang thơm lừng phủ lớp kem cheese béo ngậy.',
                'status' => 'active',
            ]);
            $p3 = Product::firstOrCreate(['name' => 'Cà Phê Sữa Đá Sài Gòn'], [
                'category_id' => $catCaPhe->id,
                'description' => 'Cà phê Robusta đậm đà hòa quyện sữa đặc.',
                'status' => 'active',
            ]);
            $p4 = Product::firstOrCreate(['name' => 'Bạc Xỉu Đá'], [
                'category_id' => $catCaPhe->id,
                'description' => 'Nhiều sữa ít cà phê, ngọt ngào dễ uống.',
                'status' => 'active',
            ]);
            $p5 = Product::firstOrCreate(['name' => 'Trà Đào Cam Sả'], [
                'category_id' => $catTraTraiCay->id,
                'description' => 'Trà đen ủ lạnh cùng đào ngâm giòn, cam vàng và sả thơm.',
                'status' => 'active',
            ]);
            $p6 = Product::firstOrCreate(['name' => 'Trà Vải Hoa Hồng'], [
                'category_id' => $catTraTraiCay->id,
                'description' => 'Hương hoa hồng dịu nhẹ kết hợp vải thiều ngọt thanh.',
                'status' => 'active',
            ]);
            $p7 = Product::firstOrCreate(['name' => 'Matcha Đá Xay'], [
                'category_id' => $catDaXay->id,
                'description' => 'Bột trà xanh Nhật Bản xay nhuyễn cùng sữa và kem tươi.',
                'status' => 'active',
            ]);
            $p8 = Product::firstOrCreate(['name' => 'Chocolate Cookie Đá Xay'], [
                'category_id' => $catDaXay->id,
                'description' => 'Sô-cô-la đậm vị xay cùng bánh quy Oreo giòn tan.',
                'status' => 'active',
            ]);

            // 6.1. ProductSizes (giá giả lập phục vụ kiểm thử cho 8 sản phẩm mẫu, không đụng sản phẩm CMS)
            $samplePrices = [
                [$p1, [$sizeS->id => 29000, $sizeM->id => 35000, $sizeL->id => 41000]],
                [$p2, [$sizeS->id => 36000, $sizeM->id => 42000, $sizeL->id => 48000]],
                [$p3, [$sizeS->id => 25000, $sizeM->id => 29000, $sizeL->id => 35000]],
                [$p4, [$sizeS->id => 28000, $sizeM->id => 32000, $sizeL->id => 38000]],
                [$p5, [$sizeM->id => 39000, $sizeL->id => 45000]],
                [$p6, [$sizeM->id => 40000, $sizeL->id => 46000]],
                [$p7, [$sizeM->id => 49000, $sizeL->id => 55000]],
                [$p8, [$sizeM->id => 52000, $sizeL->id => 59000]],
            ];

            foreach ($samplePrices as [$product, $sizesMap]) {
                foreach ($sizesMap as $sizeId => $price) {
                    ProductSize::firstOrCreate(
                        ['product_id' => $product->id, 'size_id' => $sizeId],
                        ['price' => $price, 'status' => 'active']
                    );
                }
            }

            // 6.2. ProductToppings mẫu (chỉ gán khi bảng đang trống để không ghi đè dữ liệu CMS)
            if (DB::table('product_toppings')->count() === 0) {
                $tThachRauCau = Topping::where('name', 'Thạch rau câu')->first();

                $productToppingsMap = [
                    'Trà Sữa' => array_filter([$tTranChauDen->id, $tTranChauTrang->id, $tKemCheese->id, $tPudding->id]),
                    'Trà Trái Cây' => array_filter([$tTranChauTrang->id, $tThachDao->id, $tThachRauCau?->id]),
                    'Đá Xay' => array_filter([$tTranChauDen->id, $tKemCheese->id, $tPudding->id]),
                    'Cà Phê' => array_filter([$tTranChauDen->id, $tKemCheese->id]),
                ];

                $allCategories = Category::with('products')->get();
                foreach ($allCategories as $category) {
                    $toppingIds = $productToppingsMap[$category->name] ?? [];
                    if (empty($toppingIds)) {
                        continue;
                    }
                    foreach ($category->products as $product) {
                        $product->toppings()->syncWithoutDetaching($toppingIds);
                    }
                }
            }

            // 6.3. ToppingConflicts mẫu (chỉ thêm khi bảng đang trống, chuẩn hóa cặp min/max)
            if (DB::table('topping_conflicts')->count() === 0) {
                $conflictPairs = [
                    [$tTranChauDen->id, $tTranChauTrang->id, 'warning', 'Hai loại trân châu có độ dai khác nhau, kết hợp có thể làm món uống quá đặc.'],
                    [$tKemCheese->id, $tThachDao->id, 'block', 'Kem Cheese béo mặn không phù hợp với vị chua ngọt của Thạch đào.'],
                    [$tKemCheese->id, $tPudding->id, 'warning', 'Kết hợp Kem Cheese và Pudding trứng sẽ khá béo ngậy.'],
                ];

                foreach ($conflictPairs as [$idA, $idB, $type, $reason]) {
                    $minId = min($idA, $idB);
                    $maxId = max($idA, $idB);
                    \App\Models\ToppingConflict::firstOrCreate(
                        [
                            'topping_id' => $minId,
                            'conflicting_topping_id' => $maxId,
                        ],
                        [
                            'type' => $type,
                            'reason' => $reason,
                            'is_active' => true,
                        ]
                    );
                }
            }

            // 7. Sample Orders (chỉ tạo nếu chưa có đơn hàng nào)
            if (Order::count() === 0) {
                $ordersData = [
                    [
                        'user_id' => $customer1->id,
                        'delivery_staff_id' => $staff->id,
                        'order_code' => 'HC-20261202-001',
                        'delivery_method' => 'delivery',
                        'delivery_address' => '123 Nguyễn Văn Cừ, Quận 5, TP.HCM',
                        'receiver_name' => $customer1->name,
                        'receiver_phone' => $customer1->phone,
                        'subtotal' => 77000,
                        'delivery_fee' => 15000,
                        'total_amount' => 92000,
                        'payment_method' => 'cash',
                        'payment_status' => 'paid',
                        'order_status' => 'completed',
                        'note' => 'Giao giờ hành chính',
                        'items' => [
                            ['product' => $p1, 'size_name' => 'M', 'unit_price' => 35000, 'quantity' => 1, 'sugar_level' => 70, 'ice_level' => 50],
                            ['product' => $p2, 'size_name' => 'M', 'unit_price' => 42000, 'quantity' => 1, 'sugar_level' => 50, 'ice_level' => 70],
                        ],
                    ],
                    [
                        'user_id' => $customer2->id,
                        'delivery_staff_id' => $staff->id,
                        'order_code' => 'HC-20261202-002',
                        'delivery_method' => 'delivery',
                        'delivery_address' => '45 Lê Lợi, Quận 1, TP.HCM',
                        'receiver_name' => $customer2->name,
                        'receiver_phone' => $customer2->phone,
                        'subtotal' => 78000,
                        'delivery_fee' => 15000,
                        'total_amount' => 93000,
                        'payment_method' => 'banking',
                        'payment_status' => 'paid',
                        'order_status' => 'preparing',
                        'note' => 'Ít đá giúp mình',
                        'items' => [
                            ['product' => $p5, 'size_name' => 'L', 'unit_price' => 39000, 'quantity' => 2, 'sugar_level' => 100, 'ice_level' => 50],
                        ],
                    ],
                    [
                        'user_id' => $customer1->id,
                        'delivery_staff_id' => null,
                        'order_code' => 'HC-20261202-003',
                        'delivery_method' => 'pickup',
                        'delivery_address' => 'Tại quầy Huvy Cup',
                        'receiver_name' => $customer1->name,
                        'receiver_phone' => $customer1->phone,
                        'subtotal' => 61000,
                        'delivery_fee' => 0,
                        'total_amount' => 61000,
                        'payment_method' => 'momo',
                        'payment_status' => 'unpaid',
                        'order_status' => 'pending',
                        'note' => null,
                        'items' => [
                            ['product' => $p3, 'size_name' => 'M', 'unit_price' => 29000, 'quantity' => 1, 'sugar_level' => 100, 'ice_level' => 100],
                            ['product' => $p4, 'size_name' => 'M', 'unit_price' => 32000, 'quantity' => 1, 'sugar_level' => 70, 'ice_level' => 70],
                        ],
                    ],
                ];

                foreach ($ordersData as $data) {
                    $items = $data['items'];
                    unset($data['items']);
                    $order = Order::create($data);

                    foreach ($items as $item) {
                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_id' => $item['product']->id,
                            'product_name' => $item['product']->name,
                            'size_name' => $item['size_name'],
                            'unit_price' => $item['unit_price'],
                            'quantity' => $item['quantity'],
                            'sugar_level' => $item['sugar_level'],
                            'ice_level' => $item['ice_level'],
                            'subtotal' => $item['unit_price'] * $item['quantity'],
                        ]);
                    }

                    Payment::create([
                        'order_id' => $order->id,
                        'payment_method' => $order->payment_method,
                        'amount' => $order->total_amount,
                        'transaction_code' => 'TXN-' . strtoupper(substr(md5($order->order_code), 0, 8)),
                        'payment_status' => $order->payment_status,
                        'paid_at' => $order->payment_status === 'paid' ? now() : null,
                    ]);
                }
            }
        });
    }
}
