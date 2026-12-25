# Huvy Cup Backend API Guide (MVP — 23 Customer APIs)

- **Base URL (local):** `http://127.0.0.1:8000`
- **Headers mặc định:** `Accept: application/json`, `Content-Type: application/json`
- **Headers bảo vệ (các endpoint cần đăng nhập):** `Authorization: Bearer <token>`
- **Middleware bảo vệ:** `auth:sanctum` + `active` (`status === 'active'`) + `customer` (`role === 'customer'`).

---

## 1. Customer Authentication (4 API)

### 1.1. `POST /api/register` *(Public)*
- **Body:**
  ```json
  {
    "name": "Nguyen Van A",
    "email": "user@example.com",
    "phone": "0912345678",
    "password": "password123",
    "password_confirmation": "password123"
  }
  ```
  - `phone`: `string|null` (hỗ trợ `0xxxxxxxxx` hoặc `+84xxxxxxxxx`, chuẩn hóa về `0xxxxxxxxx`, unique).
  - `password`: tối thiểu 8 ký tự, tối đa 72 byte, bắt buộc `password_confirmation`.
  - Backend luôn tự gán `role = 'customer'`, `status = 'active'`.
- **Response `201 Created`:**
  ```json
  {
    "message": "Đăng ký tài khoản thành công.",
    "data": {
      "user": {
        "id": 10,
        "name": "Nguyen Van A",
        "email": "user@example.com",
        "phone": "0912345678",
        "avatar": null,
        "status": "active",
        "role": "customer",
        "created_at": "2026-12-25T10:00:00+07:00"
      },
      "token": "<bearer_token>",
      "token_type": "Bearer"
    }
  }
  ```
- **Lỗi:** `422` (validation / trùng email hoặc phone), `500`.

### 1.2. `POST /api/login` *(Public, Rate Limit: 5 lần sai / 60s)*
- **Body:**
  ```json
  { "email": "user@example.com", "password": "password123", "device_name": "iPhone 15" }
  ```
  - `device_name`: `string|null` (mặc định `mobile-app`).
- **Response `200 OK`:** giống `data` của `/api/register`.
- **Lỗi:** `401` (sai email/mật khẩu), `403` (bị khóa hoặc không phải `customer`), `422`, `429` (`{ "message": "...", "retry_after": 60 }`).

### 1.3. `GET /api/user` *(Protected)*
- **Response `200 OK`:** `{ "data": { "id": 10, "name": "...", "email": "...", "phone": "...", "avatar": null, "status": "active", "role": "customer", "created_at": "..." } }`.
- **Lỗi:** `401`, `403`.

### 1.4. `POST /api/logout` *(Protected)*
- **Response `200 OK`:** `{ "message": "Đăng xuất thành công." }`.
- **Lỗi:** `401`, `403`.

---

## 2. Menu Catalog (4 API)

### 2.1. `GET /api/categories` *(Public)*
- **Response `200 OK`:** `{ "data": [{ "id": 1, "name": "Trà Sữa", "description": "...", "image": "http://.../...", "status": "active", "created_at": "..." }] }`. (`image`: `string|null`, `description`: `string|null`).

### 2.2. `GET /api/categories/{id}` *(Public)*
- **Response `200 OK`:** `{ "data": { ... } }`
- **Lỗi:** `404` (không tồn tại hoặc `inactive`).

### 2.3. `GET /api/products` *(Public)*
- **Query:** `category_id` (`int`), `search` (`string`), `page` (`int`), `per_page` (`int`, mặc định `12`, tối đa `50`).
- **Response `200 OK`:**
  ```json
  {
    "data": [
      {
        "id": 1,
        "name": "Trà Sữa Trân Châu Đường Đen",
        "description": "...",
        "image": "http://127.0.0.1:8000/uploads/products/123.jpg",
        "category": { "id": 1, "name": "Trà Sữa" },
        "min_price": 29000,
        "max_price": 41000
      }
    ],
    "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
    "meta": { "current_page": 1, "last_page": 1, "per_page": 12, "total": 10 }
  }
  ```

### 2.4. `GET /api/products/{id}` *(Public)*
- **Response `200 OK`:**
  ```json
  {
    "data": {
      "id": 1,
      "name": "Trà Sữa Trân Châu Đường Đen",
      "description": "...",
      "image": null,
      "category": { "id": 1, "name": "Trà Sữa" },
      "sizes": [{ "id": 1, "name": "S", "price": 29000 }],
      "toppings": [{ "id": 1, "name": "Trân châu đen", "price": 8000, "image": null }],
      "topping_conflicts": [
        { "id": 1, "topping_id": 1, "conflicting_topping_id": 2, "type": "warning", "reason": "..." }
      ],
      "sugar_levels": [0, 30, 50, 70, 100],
      "ice_levels": [0, 30, 50, 70, 100],
      "default_sugar_level": 100,
      "default_ice_level": 100,
      "topping_limits": {
        "max_types": 5,
        "max_quantity_per_topping": 2,
        "max_total_portions": 6
      }
    }
  }
  ```
- **Lỗi:** `404` (sản phẩm/category `inactive` hoặc không có size `active`).

---

## 3. Giỏ hàng — Cart (5 API, *Protected*)

### 3.1. `GET /api/cart`
- **Response `200 OK`:**
  ```json
  {
    "data": {
      "id": 1,
      "items": [
        {
          "id": 5,
          "product_id": 1,
          "product_name": "Trà Sữa Trân Châu Đường Đen",
          "product_image": null,
          "size_id": 2,
          "size_name": "M",
          "quantity": 2,
          "sugar_level": 70,
          "ice_level": 100,
          "note": "Ít ngọt",
          "toppings": [
            { "topping_id": 1, "name": "Trân châu đen", "price": 8000, "quantity": 1, "is_active": true, "subtotal_per_cup": 8000 }
          ],
          "base_price": 35000,
          "topping_total_per_cup": 8000,
          "cup_price": 43000,
          "item_subtotal": 86000,
          "is_available": true,
          "issues": [],
          "warnings": []
        }
      ],
      "subtotal": 86000,
      "total_items": 2,
      "has_unavailable_items": false,
      "warnings": []
    }
  }
  ```

### 3.2. `POST /api/cart/items`
- **Body:**
  ```json
  {
    "product_id": 1,
    "size_id": 2,
    "quantity": 2,
    "sugar_level": 70,
    "ice_level": 50,
    "note": "Ít ngọt",
    "toppings": [{ "topping_id": 1, "quantity": 1 }]
  }
  ```
- **Response `201 Created`:** `{ "message": "Đã thêm món vào giỏ hàng.", "data": <cart>, "warnings": [...] }`.
- **Lỗi:** `401`, `403`, `422` (validation / `block` conflict / vượt giới hạn topping).

### 3.3. `PUT /api/cart/items/{id}`
- **Body:** giống `POST /api/cart/items` (thay thế toàn bộ cấu hình; tự gộp nếu trùng dòng khác).
- **Response `200 OK`:** `{ "message": "Đã cập nhật món trong giỏ hàng.", "data": <cart>, "warnings": [...] }`.
- **Lỗi:** `401`, `403`, `404` (không tìm thấy hoặc thuộc user khác), `422`.

### 3.4. `DELETE /api/cart/items/{id}`
- **Response `200 OK`:** `{ "message": "Đã xóa món khỏi giỏ hàng.", "data": <cart> }`.
- **Lỗi:** `401`, `403`, `404`.

### 3.5. `DELETE /api/cart`
- **Response `200 OK`:** `{ "message": "Đã làm trống giỏ hàng.", "data": <cart_rỗng> }`.

---

## 4. Địa chỉ giao hàng — Addresses (5 API, *Protected*)

### 4.1. `GET /api/addresses`
- **Response `200 OK`:** `{ "data": [{ "id": 1, "recipient_name": "A", "phone": "0912345678", "label": "Nhà", "address": "123 Nguyễn Văn Cừ", "is_default": true, "created_at": "..." }] }`.

### 4.2. `POST /api/addresses`
- **Body:** `{ "recipient_name": "A", "phone": "0912345678", "label": "Nhà", "address": "123 Nguyễn Văn Cừ", "is_default": false }` (`label`: `string|null`).
- **Response `201 Created`:** `{ "message": "Đã thêm địa chỉ giao hàng.", "data": <address> }`.
- **Lỗi:** `401`, `403`, `422`.

### 4.3. `PUT /api/addresses/{id}`
- **Body:** giống `POST /api/addresses`.
- **Response `200 OK`:** `{ "message": "Đã cập nhật địa chỉ.", "data": <address> }`.
- **Lỗi:** `401`, `403`, `404`, `422`.

### 4.4. `DELETE /api/addresses/{id}`
- **Response `200 OK`:** `{ "message": "Đã xóa địa chỉ." }` (nếu xóa mặc định tự chọn 1 địa chỉ còn lại).
- **Lỗi:** `401`, `403`, `404`.

### 4.5. `PATCH /api/addresses/{id}/default`
- **Response `200 OK`:** `{ "message": "Đã đặt làm địa chỉ mặc định.", "data": <address> }`.
- **Lỗi:** `401`, `403`, `404`.

---

## 5. Checkout & Orders (5 API, *Protected*)

### 5.1. `POST /api/checkout/preview`
- **Body:**
  ```json
  {
    "delivery_method": "delivery",
    "address_id": 1,
    "receiver_name": null,
    "receiver_phone": null,
    "payment_method": "cash",
    "note": "Gọi khi giao"
  }
  ```
  - `delivery`: bắt buộc `address_id` thuộc sở hữu user.
  - `pickup`: `delivery_fee = 0`, bắt buộc tên & SĐT hợp lệ (tự lấy từ profile nếu bỏ trống).
  - `banking`: yêu cầu backend đã cấu hình `HUVY_BANK_*`.
- **Response `200 OK`:**
  ```json
  {
    "data": {
      "items": [...],
      "subtotal": 86000,
      "delivery_fee": 15000,
      "total_amount": 101000,
      "delivery_method": "delivery",
      "payment_method": "cash",
      "receiver": { "address_id": 1, "delivery_address": "...", "receiver_name": "...", "receiver_phone": "..." },
      "note": "Gọi khi giao",
      "warnings": [],
      "can_place_order": true,
      "checkout_token": "<base64>.<hmac_sha256>",
      "checkout_token_expires_at": 1798171300,
      "fingerprint": "<sha256>"
    },
    "warnings": []
  }
  ```
- **Lỗi:** `401`, `403`, `422`.

### 5.2. `POST /api/orders`
- **Headers bắt buộc:** `Idempotency-Key: <uuid>` (tối đa 128 ký tự).
- **Body:** giống `checkout/preview` + `expected_total_amount` (`int`) + `checkout_token` (`string`).
- **Response `201 Created`:**
  ```json
  {
    "message": "Đặt hàng thành công.",
    "data": {
      "id": 12,
      "order_code": "HC-20261225-AB12CD",
      "delivery_method": "delivery",
      "delivery_address": "...",
      "receiver_name": "...",
      "receiver_phone": "...",
      "subtotal": 86000,
      "delivery_fee": 15000,
      "total_amount": 101000,
      "payment_method": "banking",
      "payment_status": "unpaid",
      "order_status": "pending",
      "note": "Gọi khi giao",
      "can_cancel": true,
      "bank_transfer_info": {
        "bank_name": "Vietcombank",
        "account_number": "0000000000",
        "account_name": "CONG TY HUVY CUP",
        "amount": 101000,
        "transfer_content": "HC-20261225-AB12CD"
      },
      "payment": {
        "payment_method": "banking",
        "amount": 101000,
        "payment_status": "pending",
        "transaction_code": null,
        "paid_at": null
      },
      "items": [...],
      "status_histories": [{ "old_status": null, "new_status": "pending", "note": "Khách hàng tạo đơn hàng.", "created_at": "..." }],
      "created_at": "..."
    },
    "warnings": []
  }
  ```
- **Lỗi:** `401`, `403`, `409` (giá/giỏ/note/địa chỉ thay đổi, token hết hạn/giả mạo, hoặc `Idempotency-Key` dùng với payload khác), `422`.

### 5.3. `GET /api/orders`
- **Query:** `status` (`string`), `page` (`int`), `per_page` (`int`, mặc định `10`, tối đa `50`).
- **Response `200 OK`:** phân trang `{ "data": [...], "links": {...}, "meta": {...} }`.

### 5.4. `GET /api/orders/{id}`
- **Response `200 OK`:** `{ "data": <order_detail> }`. (`bank_transfer_info` là `null` nếu không phải `banking`, hoặc đã `paid`/`cancelled`/`refunded`.)
- **Lỗi:** `401`, `403`, `404`.

### 5.5. `PATCH /api/orders/{id}/cancel`
- **Body:** `{ "reason": "Đổi ý" }` (`reason`: `string|null`, tối đa 255).
- **Điều kiện:** chỉ `order_status = 'pending'` **và** `payment_status = 'unpaid'`.
- **Response `200 OK`:** `{ "message": "Đã hủy đơn hàng.", "data": <order_detail> }`.
- **Lỗi:** `401`, `403`, `404`, `409`.
