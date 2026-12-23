# Kiểm thử giao diện tự động (Playwright - Page Object Model)

Thư mục này chứa bộ kiểm thử E2E giao diện cho hệ thống **BarberShop** (học phần COMP1307 - Nhóm 04), được tổ chức theo mô hình **Page Object Model (POM)**.

## Cấu trúc thư mục

```text
tests/ui/
├── package.json
├── playwright.config.js
├── pages/
│   ├── AdminDashboardPage.js
│   ├── HomeBookingPage.js
│   ├── LoginPage.js
│   ├── LoyaltyPage.js
│   ├── MySchedulesPage.js
│   └── PromoCodesPage.js
└── specs/
    └── barbershop.e2e.spec.js
```

## Danh sách 6 kịch bản E2E

| Mã kịch bản | Yêu cầu | Nội dung kiểm thử |
| --- | --- | --- |
| `E2E-UI-001` | `R06` | Đăng nhập thất bại khi nhập sai mật khẩu |
| `E2E-UI-002` | `R06`, `R01` | Đăng nhập khách hàng thành công và mở khóa form đặt lịch |
| `E2E-UI-003` | `R01` | Khách đặt lịch hẹn qua API khung giờ trống, kiểm tra `My Schedules` và hủy lịch |
| `E2E-UI-004` | `R03` | Xem trang mã giảm giá công khai và chặn mã không hợp lệ khi đặt lịch |
| `E2E-UI-005` | `R04` | Xem trang Khách hàng thân thiết hiển thị điểm và đủ 4 hạng thành viên |
| `E2E-UI-006` | `R06` | Kiểm tra phân quyền RBAC (chặn Customer vào Admin/Barber, Admin vào Dashboard) |

## Cách cài đặt và chạy

1. Cài dependencies:
   ```bash
   cd tests/ui
   npm install
   ```
   *(Mặc định cấu hình dùng sẵn Google Chrome qua `channel: 'chrome'`. Nếu chạy trên máy chưa có Chrome hoặc CI Linux, chạy `PW_CHANNEL="" npx playwright install chromium`.)*

2. Chạy ứng dụng Laravel tại `http://127.0.0.1:8000` (hoặc đặt biến `BASE_URL` tương ứng):
   ```bash
   cd tests/ui
   npm test
   ```

3. Xem giao diện trình duyệt khi quay video demo hoặc mở báo cáo HTML:
   ```bash
   npm run test:headed
   npm run report
   ```

> **Lưu ý tài khoản mẫu:** Nếu chạy trên DB đã seed bằng `DatabaseSeeder` + `BarberSeeder`, tài khoản khách hàng là `khachhang1@gmail.com` / `password` và tài khoản admin là `admin@gmail.com` / `admin123` (có thể ghi đè qua biến môi trường `ADMIN_PASSWORD`).
