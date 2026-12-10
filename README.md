# KTPMCB_Barbershop – Hệ thống Quản lý Tiệm Cắt Tóc (BarberShop)

[![CI - Kiểm thử tự động BarberShop](https://github.com/HuyGiaTran/KTPMCB_Barbershop/actions/workflows/ci.yml/badge.svg)](https://github.com/HuyGiaTran/KTPMCB_Barbershop/actions/workflows/ci.yml)

Kho lưu trữ tiểu luận cuối kỳ (**Bài đánh giá A.2.6**) học phần **COMP1307 – Kiểm thử phần mềm cơ bản**, Khoa Công nghệ Thông tin, Trường Đại học Sư phạm TP. Hồ Chí Minh (Học kỳ I, năm học 2026–2027).

- **Nhóm thực hiện:** Nhóm 04 – Xuân Hạ Thu Đông
- **Hướng đề tài:** Hướng B – Tự xây dựng rồi kiểm thử
- **Đối tượng kiểm thử:** Ứng dụng web Quản lý Tiệm Cắt Tóc **BarberShop** (Laravel 13.x / PHP 8.3+ / MySQL 8.0)

---

## 1. Thành viên và phân công công việc

| STT | Thành viên | Vai trò / Nội dung phụ trách chính |
| :-: | :--- | :--- |
| 1 | **Trần Nguyễn Gia Huy** *(Trưởng nhóm)* | Thiết lập kho GitHub, cấu hình CI (GitHub Actions), kiểm thử chức năng Thanh toán VNPAY & Phân tích hộp trắng hàm tính giảm giá |
| 2 | **Ngô Đăng Khoa** | Viết đặc tả yêu cầu, thiết kế ca kiểm thử (EP/BVA) cho chức năng Đặt lịch hẹn & Quản lý lịch nghỉ của thợ |
| 3 | **Nguyễn Đặng Hùng Tấn** | Thiết kế Bảng quyết định cho Mã giảm giá, kiểm thử chức năng Tích điểm thành viên & Xuất hóa đơn PDF |
| 4 | **Trần Ngọc Tường Vy** | Xây dựng kịch bản kiểm thử tự động giao diện (Playwright), tổng hợp báo cáo lỗi trên GitHub Issues & biên tập Slide/Video demo |

---

## 2. Phạm vi kiểm thử chính

- Đặt lịch hẹn & chống trùng khung giờ (Appointment & Overlap Protection)
- Thanh toán (Tiền mặt & VNPAY Sandbox – Checksum/IPN/Callback)
- Áp dụng mã giảm giá (Promo Code – nhiều điều kiện kết hợp)
- Tích điểm & nâng hạng thành viên (Loyalty Program)
- Quản lý lịch làm việc & lịch nghỉ của thợ (Barber Schedule & Leave Request)
- Xuất hóa đơn PDF (Invoice PDF)

---

## 3. Cấu trúc kho GitHub

Cấu trúc tuân thủ đúng **Mục 8 – Yêu cầu kho GitHub** trong Hướng dẫn tiểu luận COMP1307:

```text
KTPMCB_Barbershop/
├── README.md                                  # Mô tả, hướng dẫn cài đặt và chạy kiểm thử
├── .gitignore                                 # Loại trừ tệp nhạy cảm (.env), vendor, node_modules, log
├── app/                                       # Mã nguồn ứng dụng Laravel BarberShop (Hướng B)
│   ├── app/                                   # Models, Controllers, Services, Observers, Events
│   ├── database/                              # Migrations, Seeders, Factories
│   ├── resources/                             # Views (Blade), CSS, JS
│   ├── routes/                                # web.php, api.php
│   ├── tests/                                 # Bộ kiểm thử Laravel (Unit & Feature)
│   ├── composer.json                          # Khai báo thư viện PHP & autoload
│   ├── phpunit.xml                            # Cấu hình PHPUnit (quét cả app/tests và tests/unit)
│   └── .env.example                           # Mẫu biến môi trường (không chứa khóa thật)
├── tests/
│   ├── unit/                                  # Kiểm thử đơn vị PHPUnit bổ sung (hộp trắng, EP/BVA)
│   ├── ui/                                    # Kịch bản kiểm thử tự động giao diện (Playwright)
│   ├── api/                                   # Bộ sưu tập kiểm thử API (Postman)
│   └── data/                                  # Tệp CSV dữ liệu kiểm thử
├── docs/                                      # Kế hoạch kiểm thử, đặc tả, tệp Excel, báo cáo
│   └── Ke_hoach_kiem_thu_nhap_Nhom_04.pdf     # Kế hoạch kiểm thử nháp Nhóm 04
└── .github/
    ├── workflows/
    │   └── ci.yml                             # GitHub Actions chạy PHPUnit & lưu artifact mỗi push/PR
    ├── ISSUE_TEMPLATE/
    │   └── bug_report.md                      # Mẫu báo cáo lỗi (Bảng 5.1.3 giáo trình COMP1307)
    └── tao-nhan.sh                            # Script tạo bộ nhãn severity/priority/status cho Issues
```

---

## 4. Yêu cầu môi trường

Để cài đặt và chạy ứng dụng/kiểm thử trên máy mới, cần cài đặt:

- **PHP:** `>= 8.3` (kèm extension: `pdo_sqlite`, `pdo_mysql`, `mbstring`, `xml`, `bcmath`, `curl`, `zip`, `gd`, `dom`; khuyến nghị cài thêm `pcov` hoặc `xdebug` để đo độ bao phủ mã nguồn)
- **Composer:** `>= 2.x`
- **Node.js & npm:** Node `>= 20.x` (cho Vite frontend & Playwright UI test)
- **CSDL:** MySQL `8.0+` (chạy ứng dụng thực tế) hoặc SQLite (mặc định dùng `:memory:` khi chạy PHPUnit)

---

## 5. Hướng dẫn cài đặt và chạy ứng dụng

### Bước 1: Clone kho mã nguồn

```bash
git clone https://github.com/HuyGiaTran/KTPMCB_Barbershop.git
cd KTPMCB_Barbershop/app
```

### Bước 2: Cài đặt thư viện PHP và Frontend

```bash
composer install
npm install
npm run build
```

### Bước 3: Cấu hình biến môi trường (`.env`)

```bash
cp .env.example .env
php artisan key:generate
```

Mở tệp `app/.env` và cập nhật thông tin CSDL cục bộ của bạn (MySQL hoặc SQLite). Nếu kiểm thử tích hợp VNPAY Sandbox, điền thông số cá nhân vào các biến `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET` trong tệp `.env` cục bộ (**tuyệt đối không commit tệp `.env` hoặc khóa thật lên GitHub**).

### Bước 4: Khởi tạo CSDL và dữ liệu mẫu

```bash
php artisan migrate --seed
```

### Bước 5: Khởi chạy ứng dụng

```bash
php artisan serve
```

Truy cập ứng dụng tại: `http://127.0.0.1:8000`

*(Tài khoản mẫu do `DatabaseSeeder` tạo cho môi trường cục bộ: `admin@gmail.com` / `password` và `api_test@gmail.com` / `password`.)*

---

## 6. Hướng dẫn chạy kiểm thử

### 6.1. Kiểm thử đơn vị & tích hợp (PHPUnit)

PHPUnit sử dụng SQLite `:memory:` (được cấu hình sẵn trong `app/phpunit.xml`), không cần cấu hình MySQL vẫn chạy được ngay:

```bash
cd app

# Chạy toàn bộ bộ kiểm thử (bao gồm app/tests/Unit, app/tests/Feature và tests/unit)
php artisan test

# Hoặc chạy trực tiếp bằng PHPUnit với định dạng testdox
./vendor/bin/phpunit --testdox

# Chỉ chạy kiểm thử đơn vị (Unit)
./vendor/bin/phpunit --testsuite Unit

# Xuất báo cáo độ bao phủ (yêu cầu cài pcov hoặc xdebug)
./vendor/bin/phpunit --coverage-html ../coverage
```

### 6.2. Kiểm thử tự động giao diện (Playwright)

```bash
cd tests/ui
npm install
npx playwright install
npx playwright test
```

### 6.3. Kiểm thử API (Postman / Newman)

Import tệp `tests/api/BarberShop_Postman_Collection.json` vào Postman hoặc chạy dòng lệnh với Newman khi ứng dụng đang chạy ở `http://127.0.0.1:8000`:

```bash
npx newman run tests/api/BarberShop_Postman_Collection.json
```

### 6.4. Tích hợp liên tục (GitHub Actions CI)

Mỗi khi có `push` hoặc `pull_request`, workflow `.github/workflows/ci.yml` sẽ tự động:
1. Cài đặt PHP 8.3 và các thư viện Composer.
2. Khởi tạo môi trường kiểm thử từ `.env.example`.
3. Thực thi toàn bộ bộ kiểm thử PHPUnit.
4. Lưu tệp báo cáo kết quả (`phpunit-junit.xml`) làm Artifact trên GitHub Actions.

---

## 7. Quy ước quản lý lỗi và đóng góp

- **Tạo bộ nhãn GitHub Issues** (chạy 1 lần với GitHub CLI đã đăng nhập):
  ```bash
  bash .github/tao-nhan.sh
  ```
- **Báo cáo lỗi:** Sử dụng mẫu có sẵn tại `.github/ISSUE_TEMPLATE/bug_report.md`, gắn đầy đủ nhãn `severity:*`, `priority:*`, `status:*`.
- **Liên kết commit sửa lỗi với Issue:** Ghi `fixes #<số_issue>` trong nội dung commit (ví dụ: `fix: prevent double booking for same barber slot (fixes #12)`).
- **Bảo mật:** Không commit `.env`, mật khẩu thật, khóa API, hay dữ liệu cá nhân thật lên kho.
