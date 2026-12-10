# Kiểm thử API (Postman / Newman)

Thư mục này chứa bộ sưu tập kiểm thử API của hệ thống BarberShop:

- `BarberShop_Postman_Collection.json`: Bộ sưu tập API (đăng ký, đăng nhập, lấy thông tin người dùng, danh sách dịch vụ...).

## Cách chạy

1. Import tệp `BarberShop_Postman_Collection.json` vào Postman (hoặc chạy bằng Newman).
2. Khởi chạy server cục bộ tại `http://127.0.0.1:8000` (`cd app && php artisan serve`).
3. Chạy bằng Newman (tùy chọn):
   ```bash
   npx newman run tests/api/BarberShop_Postman_Collection.json
   ```
