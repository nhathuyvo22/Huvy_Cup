# Mellow Backend (Laravel 12)

Hệ thống backend API và Admin CMS cho ứng dụng đặt đồ uống **Mellow** *(trước đây là Huvy Cup; giữ nguyên tên repository `Huvy_Cup`, schema DB và API contract)*.

## Thông tin nhanh
- **Framework:** Laravel 12, PHP 8.2, MySQL/MariaDB (`mellow_db`), Laravel Sanctum
- **Tài liệu API (23 Customer APIs):** [docs/API_GUIDE.md](../docs/API_GUIDE.md)
- **Hướng dẫn tích hợp React Native + Expo:** [docs/MOBILE_INTEGRATION.md](../docs/MOBILE_INTEGRATION.md)

## Khởi chạy local
```bash
composer install
cp .env.example .env
php artisan key:generate
# Cấu hình DB_DATABASE=mellow_db trong .env
php artisan migrate
php artisan serve
```

## Chạy kiểm thử tự động
```bash
php artisan test
```
Tất cả Feature Test chạy độc lập trên SQLite `:memory:` với guardrail ngăn tác động vào database MySQL/MariaDB thật.
