# Huvy Cup Backend API Guide (MVP)

Base URL (local): `http://127.0.0.1:8000`
Header mặc định: `Accept: application/json`, `Content-Type: application/json`
API yêu cầu đăng nhập: thêm header `Authorization: Bearer <token>`.

## 1. Customer Authentication
| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| `POST` | `/api/register` | Public | Đăng ký tài khoản (`customer`). Trả `201` kèm Bearer token. |
| `POST` | `/api/login` | Public | Đăng nhập (`customer`, rate limit 5 lần/60s). Trả `200` / `401` / `403` / `429`. |
| `POST` | `/api/logout` | Sanctum + Active + Customer | Thu hồi token hiện tại. |
| `GET` | `/api/user` | Sanctum + Active + Customer | Lấy thông tin khách hàng đang đăng nhập. |

## 2. Menu Catalog
| Method | Endpoint | Auth | Query / Ghi chú |
|---|---|---|---|
| `GET` | `/api/categories` | Public | Danh sách danh mục `active`. |
| `GET` | `/api/categories/{id}` | Public | Chi tiết danh mục `active`. |
| `GET` | `/api/products` | Public | `category_id`, `search`, `page`, `per_page` (tối đa `50`). |
| `GET` | `/api/products/{id}` | Public | Chi tiết món kèm `sizes`, `toppings`, `topping_conflicts`, `sugar_levels`, `ice_levels`, `topping_limits`. |

## 3. Giỏ hàng (Cart)
Tất cả yêu cầu `Authorization: Bearer <token>` (`active` + `customer`).
| Method | Endpoint | Mô tả |
|---|---|---|
| `GET` | `/api/cart` | Xem giỏ hàng (giá live, `warnings`, `is_available`). |
| `POST` | `/api/cart/items` | Thêm món (`product_id`, `size_id`, `quantity`, `sugar_level`, `ice_level`, `note`, `toppings[]`). Tự gộp nếu giống hệt cấu hình. |
| `PUT` | `/api/cart/items/{id}` | Cập nhật cấu hình dòng giỏ hàng (tự gộp nếu trùng). |
| `DELETE` | `/api/cart/items/{id}` | Xóa 1 món khỏi giỏ. |
| `DELETE` | `/api/cart` | Làm trống giỏ hàng. |

## 4. Địa chỉ giao hàng (Addresses)
Tất cả yêu cầu `Authorization: Bearer <token>` (`active` + `customer`).
| Method | Endpoint | Mô tả |
|---|---|---|
| `GET` | `/api/addresses` | Danh sách địa chỉ của khách hàng. |
| `POST` | `/api/addresses` | Thêm địa chỉ (địa chỉ đầu tiên tự là mặc định). |
| `PUT` | `/api/addresses/{id}` | Cập nhật địa chỉ. |
| `DELETE` | `/api/addresses/{id}` | Xóa địa chỉ (nếu xóa mặc định tự chọn địa chỉ khác). |
| `PATCH` | `/api/addresses/{id}/default` | Đặt làm địa chỉ mặc định. |

## 5. Checkout & Orders
Tất cả yêu cầu `Authorization: Bearer <token>` (`active` + `customer`).
| Method | Endpoint | Mô tả |
|---|---|---|
| `POST` | `/api/checkout/preview` | Xem trước đơn hàng, phí ship, tổng tiền, cảnh báo và cấp `checkout_token` (HMAC, hết hạn 15 phút). |
| `POST` | `/api/orders` | Tạo đơn hàng từ giỏ hàng. Bắt buộc header `Idempotency-Key`, body có `expected_total_amount` và `checkout_token`. Trả `409` nếu giá/giỏ thay đổi hoặc key dùng với dữ liệu khác. |
| `GET` | `/api/orders` | Lịch sử đơn hàng (`status`, `page`, `per_page`). |
| `GET` | `/api/orders/{id}` | Chi tiết đơn hàng kèm snapshot món, topping, `bank_transfer_info`, lịch sử trạng thái và `can_cancel`. |
| `PATCH` | `/api/orders/{id}/cancel` | Hủy đơn hàng (chỉ khi `order_status = pending` và `payment_status = unpaid`). |

## 6. Biến môi trường cấu hình (`config/huvy_cup.php`)
```env
HUVY_DELIVERY_FEE=15000
HUVY_FREE_SHIPPING_THRESHOLD=150000
HUVY_CHECKOUT_TOKEN_TTL_MINUTES=15
HUVY_BANK_NAME=
HUVY_BANK_ACCOUNT_NUMBER=
HUVY_BANK_ACCOUNT_NAME=
```

## 7. Chạy kiểm thử tự động
```bash
cd D:\Huvy_Cup_Project\backend
php artisan test
```
Tất cả Feature Test chạy độc lập trên SQLite `:memory:` với guardrail ngăn chạm vào database MySQL thật.
