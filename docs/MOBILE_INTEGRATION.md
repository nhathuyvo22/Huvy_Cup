# Hướng dẫn tích hợp React Native + Expo với Huvy Cup Backend

## 1. Base URL theo môi trường

| Môi trường | Base URL |
|---|---|
| **Android Emulator** | `http://10.0.2.2:8000/api` |
| **iOS Simulator** | `http://127.0.0.1:8000/api` |
| **Expo Go (điện thoại thật)** | `http://<IP_LAN_MAY_TINH>:8000/api` *(chạy `php artisan serve --host=0.0.0.0 --port=8000`)* |
| **Expo Web** | `http://127.0.0.1:8000/api` |
| **Production** | `https://<domain>/api` |

## 2. Xác thực (Bearer Token)
- Lưu `data.token` trả về từ `POST /api/login` hoặc `POST /api/register` bằng `expo-secure-store`.
- Gắn vào mọi request cần đăng nhập:
  ```http
  Authorization: Bearer <token>
  Accept: application/json
  Content-Type: application/json
  ```
- Khi gọi `POST /api/logout`, xóa token khỏi thiết bị sau khi API trả `200`.

## 3. Xử lý các mã lỗi HTTP quan trọng
- **`401 Unauthorized`**: Token hết hạn/không hợp lệ hoặc sai mật khẩu → xóa token và chuyển về màn hình đăng nhập.
- **`403 Forbidden`**: Tài khoản bị khóa (`inactive`) hoặc không có vai trò `customer` → hiển thị thông báo `message` và đăng xuất.
- **`409 Conflict`**:
  - Ở `POST /api/orders`: giá, giỏ hàng, thông tin nhận hàng, ghi chú chung hoặc `checkout_token` đã thay đổi/hết hạn → dùng dữ liệu mới trong `response.data` để hiển thị cho khách xác nhận lại rồi gọi lại `POST /api/orders` với `checkout_token` mới.
  - Ở `PATCH /api/orders/{id}/cancel`: đơn không còn ở trạng thái `pending` + `unpaid`.
  - Khi trùng `Idempotency-Key` với payload khác → sinh UUID mới cho đơn mới.
- **`422 Unprocessable Entity`**: Lỗi validation hoặc vi phạm xung đột topping `block` → hiển thị chi tiết từ `errors` / `message`.
- **`429 Too Many Requests`**: Đăng nhập sai quá 5 lần/60s → hiển thị `retry_after` giây chờ.

## 4. Checkout & Chống đặt đơn trùng (`Idempotency-Key`)
1. Gọi `POST /api/checkout/preview` để lấy `total_amount`, `warnings`, `can_place_order`, `checkout_token`.
2. Sinh một UUID duy nhất (ví dụ `crypto.randomUUID()` hoặc `uuid` v4) khi khách bấm **Đặt hàng**.
3. Gửi `POST /api/orders` kèm header `Idempotency-Key: <uuid>`, body gồm `expected_total_amount` và `checkout_token`.
4. Nếu rớt mạng và cần retry cùng thao tác đặt hàng đó, **giữ nguyên `Idempotency-Key`** để Backend trả về đúng đơn hàng đã tạo, không tạo đơn trùng.

## 5. Hình ảnh sản phẩm
- Backend trả URL đầy đủ (`http://.../uploads/products/...` hoặc `http://.../storage/...`) qua helper `ImageUrl::resolve()`.
- Nếu `image` là `null`, hiển thị ảnh placeholder trên app.
- Khi test trên Expo Go bằng IP LAN, đặt `APP_URL=http://<IP_LAN_MAY_TINH>:8000` trong `.env` backend để URL ảnh trỏ đúng máy chủ LAN.

## 6. Ghi chú thanh toán chuyển khoản (`banking`)
- Khi đơn là `banking`, `payment_status === 'unpaid'` và `order_status !== 'cancelled'`, API trả về `bank_transfer_info` (`bank_name`, `account_number`, `account_name`, `amount`, `transfer_content`).
- Khi đơn đã `paid`, `cancelled` hoặc `refunded`, `bank_transfer_info` là `null`.
- Không cho phép tự đánh dấu đã thanh toán từ app — Admin xác nhận thủ công trên CMS.
