# Phân tích Kiểm thử Hộp trắng (White-box Testing) – Hàm 1

- **Sinh viên thực hiện:** Trần Nguyễn Gia Huy (Trưởng nhóm – Nhóm 04)
- **Hàm phân tích:** `App\Services\PromoCodeService::validateAndApply(string $code, float $orderAmount, ?int $userId = null): array`
- **Tệp nguồn:** `app/app/Services/PromoCodeService.php` (dòng 24–95)
- **Mục tiêu:** Đánh số nút mã nguồn, vẽ đồ thị dòng điều khiển (CFG), tính độ phức tạp cyclomatic $V(G)$ bằng 2 cách, liệt kê tập đường cơ sở (*basis path set*), thiết lập bảng **MC/DC** cho toàn bộ 5 điều kiện ghép `&&`, và ánh xạ sang bộ ca kiểm thử tự động PHPUnit (`tests/unit/PromoCodeServiceWhiteBoxTest.php`) đạt **≥ 80% độ bao phủ nhánh** (mục tiêu **100%**).

---

## 1. Mã nguồn đã đánh số nút (`N1`–`N17`)

```php
// [N1] Entry + truy vấn mã giảm giá sau khi chuẩn hóa (trim + strtoupper)
public function validateAndApply(string $code, float $orderAmount, ?int $userId = null): array
{
    $promo = PromoCode::where('code', strtoupper(trim($code)))->first();

    if (!$promo) {                                                         // [N2] Quyết định 1
        return ['valid' => false, 'message' => 'Mã giảm giá không tồn tại.', 'discount' => 0]; // [N3]
    }

    if (!$promo->is_active) {                                              // [N4] Quyết định 2
        return ['valid' => false, 'message' => 'Mã giảm giá đã bị vô hiệu hoá.', 'discount' => 0]; // [N5]
    }

    $now = now();
    if ($promo->starts_at && $now->lt($promo->starts_at)) {                // [N6] Quyết định 3 (A1 && A2)
        return ['valid' => false, 'message' => 'Mã giảm giá chưa đến hạn sử dụng.', 'discount' => 0]; // [N7]
    }

    if ($promo->expires_at && $now->gt($promo->expires_at)) {              // [N8] Quyết định 4 (B1 && B2)
        return ['valid' => false, 'message' => 'Mã giảm giá đã hết hạn.', 'discount' => 0]; // [N9]
    }

    if ($promo->usage_limit > 0 && $promo->used_count >= $promo->usage_limit) { // [N10] Quyết định 5 (C1 && C2)
        return ['valid' => false, 'message' => 'Mã giảm giá đã hết lượt sử dụng.', 'discount' => 0]; // [N11]
    }

    if ($promo->min_order_amount !== null && $orderAmount < $promo->min_order_amount) { // [N12] Quyết định 6 (D1 && D2)
        return [                                                           // [N13]
            'valid' => false,
            'message' => 'Đơn hàng chưa đạt giá trị tối thiểu ' . number_format($promo->min_order_amount, 0, ',', '.') . 'đ.',
            'discount' => 0,
        ];
    }

    if ($userId && $this->hasUserUsedPromoCode($userId, $code)) {          // [N14] Quyết định 7 (E1 && E2)
        return [                                                           // [N15]
            'valid' => false,
            'message' => 'Bạn đã sử dụng mã giảm giá này trước đây. Mỗi khách hàng chỉ được dùng 1 lần.',
            'discount' => 0,
        ];
    }

    $discount = $promo->calculateDiscount($orderAmount);                   // [N16]
    return [
        'valid' => true,
        'message' => 'Áp dụng mã giảm giá thành công!',
        'discount' => $discount,
        'promo_code' => $promo->code,
        'discount_type' => $promo->discount_type,
        'discount_value' => (float) $promo->discount_value,
    ];
} // [N17] Exit
```

---

## 2. Đồ thị dòng điều khiển (Control Flow Graph – CFG)

```mermaid
flowchart TD
    N1["N1: Entry + truy vấn PromoCode"] --> N2{"N2: !$promo ?"}
    N2 -- "True" --> N3["N3: Return không tồn tại"]
    N2 -- "False" --> N4{"N4: !$promo->is_active ?"}
    N4 -- "True" --> N5["N5: Return vô hiệu hóa"]
    N4 -- "False" --> N6{"N6: starts_at && now < starts_at ?"}
    N6 -- "True" --> N7["N7: Return chưa đến hạn"]
    N6 -- "False" --> N8{"N8: expires_at && now > expires_at ?"}
    N8 -- "True" --> N9["N9: Return đã hết hạn"]
    N8 -- "False" --> N10{"N10: usage_limit > 0 && used >= limit ?"}
    N10 -- "True" --> N11["N11: Return hết lượt"]
    N10 -- "False" --> N12{"N12: min_order != null && amount < min ?"}
    N12 -- "True" --> N13["N13: Return chưa đạt tối thiểu"]
    N12 -- "False" --> N14{"N14: userId && hasUserUsedPromoCode ?"}
    N14 -- "True" --> N15["N15: Return đã dùng trước đó"]
    N14 -- "False" --> N16["N16: calculateDiscount + Return hợp lệ"]
    N3 --> N17(["N17: Exit"])
    N5 --> N17
    N7 --> N17
    N9 --> N17
    N11 --> N17
    N13 --> N17
    N15 --> N17
    N16 --> N17
```

---

## 3. Tính độ phức tạp Cyclomatic $V(G)$ bằng 2 cách

### Đếm số nút và số cạnh
- **Số nút ($N$):** `17` nút (`N1` đến `N17`).
- **Số cạnh ($E$):** `23` cạnh:
  - `N1 → N2` (1 cạnh)
  - 7 nút quyết định nhị phân (`N2, N4, N6, N8, N10, N12, N14`), mỗi nút có 2 cạnh đi ra (7 × 2 = 14 cạnh)
  - 8 nút trả về (`N3, N5, N7, N9, N11, N13, N15, N16`) nối về `N17` (8 cạnh)
  - Tổng: $E = 1 + 14 + 8 = 23$.

### Cách 1 – Công thức Euler
$$V(G) = E - N + 2 = 23 - 17 + 2 = \mathbf{8}$$

### Cách 2 – Đếm số nút quyết định nhị phân ($P$)
Tập nút quyết định: `{N2, N4, N6, N8, N10, N12, N14}` → $P = 7$.
$$V(G) = P + 1 = 7 + 1 = \mathbf{8}$$

### Đối chiếu thêm theo miền phẳng & điều kiện nguyên tử (MC/DC)
- **Số miền phẳng (Regions):** 7 miền kín + 1 miền vô hạn bên ngoài = **8**.
- **Độ phức tạp mở rộng (tách 5 điều kiện ghép `&&` tại `N6, N8, N10, N12, N14`):**
  Có 2 điều kiện đơn (`N2, N4`) + 5 điều kiện ghép × 2 điều kiện nguyên tử = 12 điều kiện nguyên tử ⇒ $V_{\text{ext}}(G) = 12 + 1 = \mathbf{13}$. Do đó, ta bổ sung thêm các ca **MC/DC** ngoài 8 đường cơ sở.

---

## 4. Tập đường cơ sở (*Basis Path Set* – `P1` đến `P8`)

| Đường | Chuỗi nút thực thi | Dữ liệu kiểm thử đại diện | Kết quả mong đợi | Ca PHPUnit ánh xạ |
| :---: | :--- | :--- | :--- | :--- |
| **P1** | `N1 → N2 → N3 → N17` | `code = 'NOTEXIST'`, `orderAmount = 100000`, `userId = null` | `valid = false`, `'Mã giảm giá không tồn tại.'`, `discount = 0` | `basis_p1_nonexistent_code` |
| **P2** | `N1 → N2 → N4 → N5 → N17` | Mã `INACTIVE10`, `is_active = false`, `orderAmount = 100000` | `valid = false`, `'Mã giảm giá đã bị vô hiệu hoá.'`, `discount = 0` | `basis_p2_inactive_code` |
| **P3** | `N1 → N2 → N4 → N6 → N7 → N17` | Mã `FUTURE10`, `is_active = true`, `starts_at = +2 ngày` | `valid = false`, `'Mã giảm giá chưa đến hạn sử dụng.'`, `discount = 0` | `basis_p3_not_started_yet` |
| **P4** | `N1 → N2 → N4 → N6 → N8 → N9 → N17` | Mã `EXPIRED10`, `starts_at = -5 ngày`, `expires_at = -1 ngày` | `valid = false`, `'Mã giảm giá đã hết hạn.'`, `discount = 0` | `basis_p4_expired_code` |
| **P5** | `N1 → N2 → N4 → N6 → N8 → N10 → N11 → N17` | Mã `LIMITOUT`, `usage_limit = 5`, `used_count = 5` | `valid = false`, `'Mã giảm giá đã hết lượt sử dụng.'`, `discount = 0` | `basis_p5_usage_limit_reached` |
| **P6** | `N1 → N2 → N4 → N6 → N8 → N10 → N12 → N13 → N17` | Mã `MIN200K`, `min_order_amount = 200000`, `orderAmount = 199999` | `valid = false`, `'Đơn hàng chưa đạt giá trị tối thiểu 200.000đ.'`, `discount = 0` | `basis_p6_below_min_order_amount` |
| **P7** | `N1 → N2 → N4 → N6 → N8 → N10 → N12 → N14 → N15 → N17` | Mã `ONCEONLY`, `userId = U1` đã có lịch `confirmed` dùng `ONCEONLY` | `valid = false`, `'Bạn đã sử dụng mã giảm giá này trước đây...'`, `discount = 0` | `basis_p7_user_already_used_code` |
| **P8** | `N1 → N2 → N4 → N6 → N8 → N10 → N12 → N14 → N16 → N17` | Mã `VALID20` (`fixed` 20.000đ), `orderAmount = 100000`, `userId = null` | `valid = true`, `'Áp dụng mã giảm giá thành công!'`, `discount = 20000` | `basis_p8_valid_code_applied` |

---

## 5. Bảng phân tích MC/DC cho 5 điều kiện ghép (`&&`)

Với mỗi quyết định ghép `X && Y`, bộ giá trị tối thiểu đạt **MC/DC** là `{(T, T) → T, (T, F) → F, (F, -) → F}` (cặp độc lập chứng minh `X` đổi làm đổi kết quả: `(T, T)` vs `(F, T)`; cặp chứng minh `Y` đổi làm đổi kết quả: `(T, T)` vs `(T, F)`).

| Nút | Điều kiện ghép (`X && Y`) | Ca 1 `(T, T) → True` | Ca 2 `(T, F) → False` | Ca 3 `(F, -) → False` | Cặp độc lập |
| :---: | :--- | :--- | :--- | :--- | :--- |
| **N6** | `A1`: `$promo->starts_at`<br>`A2`: `$now->lt($promo->starts_at)` | `starts_at = +2 ngày` (`T, T → T`, trả lỗi chưa đến hạn) — `basis_p3_not_started_yet` | `starts_at = -1 ngày` (`T, F → F`, đi tiếp `N8`) — `mcdc_n6_starts_at_in_past` | `starts_at = null` (`F, - → F`, đi tiếp `N8`) — `mcdc_n6_starts_at_null` | `A1`: Ca1 vs Ca3<br>`A2`: Ca1 vs Ca2 |
| **N8** | `B1`: `$promo->expires_at`<br>`B2`: `$now->gt($promo->expires_at)` | `expires_at = -1 ngày` (`T, T → T`, trả lỗi hết hạn) — `basis_p4_expired_code` | `expires_at = +2 ngày` (`T, F → F`, đi tiếp `N10`) — `mcdc_n8_expires_at_in_future` | `expires_at = null` (`F, - → F`, đi tiếp `N10`) — `mcdc_n8_expires_at_null` | `B1`: Ca1 vs Ca3<br>`B2`: Ca1 vs Ca2 |
| **N10** | `C1`: `$promo->usage_limit > 0`<br>`C2`: `$promo->used_count >= $promo->usage_limit` | `limit = 5, used = 5` (`T, T → T`, trả lỗi hết lượt) — `basis_p5_usage_limit_reached` | `limit = 10, used = 3` (`T, F → F`, đi tiếp `N12`) — `mcdc_n10_usage_below_limit` | `limit = 0, used = 5` (`F, - → F`, không giới hạn lượt, đi tiếp `N12`) — `mcdc_n10_usage_limit_zero_unlimited` | `C1`: Ca1 vs Ca3<br>`C2`: Ca1 vs Ca2 |
| **N12** | `D1`: `$promo->min_order_amount !== null`<br>`D2`: `$orderAmount < $promo->min_order_amount` | `min = 200000, amount = 199999` (`T, T → T`, trả lỗi chưa đạt tối thiểu) — `basis_p6_below_min_order_amount` | `min = 200000, amount = 200000` (`T, F → F`, đúng biên, đi tiếp `N14`) — `mcdc_n12_amount_equals_min_boundary` | `min = null, amount = 10000` (`F, - → F`, đi tiếp `N14`) — `mcdc_n12_min_order_null` | `D1`: Ca1 vs Ca3<br>`D2`: Ca1 vs Ca2 |
| **N14** | `E1`: `$userId`<br>`E2`: `$this->hasUserUsedPromoCode($userId, $code)` | `userId = U1` có lịch `confirmed` (`T, T → T`, trả lỗi đã dùng) — `basis_p7_user_already_used_code` | `userId = U1` chỉ có lịch `cancelled` (`T, F → F`, được phép dùng lại) — `mcdc_n14_user_only_cancelled_booking` | `userId = null` (`F, - → F`, khách vãng lai, đi tiếp `N16`) — `basis_p8_valid_code_applied` | `E1`: Ca1 vs Ca3<br>`E2`: Ca1 vs Ca2 |

> **Các ca bổ sung cho tính toán giảm giá & hàm liên quan trong `PromoCodeService`:**
> - Chuẩn hóa mã đầu vào (`'  sale20  '` → `'SALE20'`).
> - Loại `fixed` vượt quá tổng đơn hàng (`min($discount_value, $orderAmount)`).
> - Loại `percentage` có và không có `max_discount`.
> - Hàm `incrementUsage(PromoCode $promo)` tăng `used_count` thêm `1`.

---

## 6. Minh chứng độ bao phủ mã nguồn (Coverage Report – PCOV HTML)

- **Lệnh chạy trên GitHub Actions CI (`.github/workflows/ci.yml`):**
  ```bash
  php -d pcov.enabled=1 -d pcov.directory=app ./vendor/bin/phpunit \
    --testdox \
    --log-junit ../test-results/phpunit-junit.xml \
    --coverage-html ../test-results/coverage-html \
    --coverage-text
  ```
- **Tệp báo cáo HTML:** Tải artifact `phpunit-test-report` từ tab **Actions** trên GitHub → mở `coverage-html/Services/PromoCodeService.php.html`.
- **Ảnh chụp màn hình độ bao phủ (Huy bổ sung sau khi chạy CI):**
  `[DÁN ẢNH CHỤP MÀN HÌNH coverage-html/Services/PromoCodeService.php.html TẠI ĐÂY – mục tiêu đạt ≥ 80% (100%) dòng & nhánh]`
