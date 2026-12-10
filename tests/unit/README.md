# Kiểm thử đơn vị (Unit Tests – PHPUnit)

Thư mục này chứa các ca kiểm thử đơn vị (PHPUnit) do nhóm xây dựng cho tiểu luận COMP1307 (kiểm thử hộp trắng, kiểm thử tham số hóa EP/BVA, quy tắc nghiệp vụ: tính giảm giá, đặt lịch hẹn, tích điểm thành viên, thanh toán VNPAY...).

## Cách chạy

File `app/phpunit.xml` đã được cấu hình để tự động quét cả `app/tests/` và `tests/unit/`:

```bash
cd app
php artisan test
# Hoặc chỉ chạy bộ Unit:
./vendor/bin/phpunit --testsuite Unit
```

> Lưu ý: Đặt tên tệp kiểm thử kết thúc bằng `Test.php` (ví dụ: `PromoCodeCalculationTest.php`) và sử dụng namespace `CourseTests\Unit` (đã khai báo trong `app/composer.json`) hoặc kế thừa `PHPUnit\Framework\TestCase` / `Tests\TestCase`.
