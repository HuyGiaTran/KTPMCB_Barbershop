# Kiểm thử tự động giao diện (UI Tests – Playwright)

Thư mục này chứa các kịch bản kiểm thử tự động giao diện (Page Object Model + kịch bản E2E) bằng **Playwright** theo kế hoạch kiểm thử của nhóm (luồng đăng nhập, đặt lịch hẹn, áp dụng mã giảm giá, thanh toán, quản lý lịch nghỉ...).

## Gợi ý khởi tạo Playwright

```bash
cd tests/ui
npm init -y
npm install -D @playwright/test
npx playwright install
```

## Chạy kiểm thử

```bash
npx playwright test
```
