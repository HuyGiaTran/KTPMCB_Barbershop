const { test, expect } = require('@playwright/test');
const { LoginPage } = require('../pages/LoginPage');
const { HomeBookingPage } = require('../pages/HomeBookingPage');
const { MySchedulesPage } = require('../pages/MySchedulesPage');
const { PromoCodesPage } = require('../pages/PromoCodesPage');
const { LoyaltyPage } = require('../pages/LoyaltyPage');
const { AdminDashboardPage } = require('../pages/AdminDashboardPage');

const CUSTOMER = {
  name: 'Nguyễn Văn An',
  email: 'khachhang1@gmail.com',
  password: 'password',
};

const ADMIN = {
  email: 'admin@gmail.com',
  password: process.env.ADMIN_PASSWORD || 'admin123',
};

test.describe('BarberShop E2E - Playwright Page Object Model (6 kịch bản)', () => {
  test('E2E-UI-001 [R06] Đăng nhập thất bại khi nhập sai mật khẩu', async ({ page }) => {
    const loginPage = new LoginPage(page);
    await loginPage.goto();
    await loginPage.login(CUSTOMER.email, 'sai-mat-khau-123');

    await expect(page).toHaveURL(/\/login$/);
    const errorText = await loginPage.getErrorText();
    expect(errorText.length).toBeGreaterThan(0);
  });

  test('E2E-UI-002 [R06/R01] Đăng nhập khách hàng thành công và mở khóa form đặt lịch', async ({ page }) => {
    const loginPage = new LoginPage(page);
    const bookingPage = new HomeBookingPage(page);

    await loginPage.goto();
    await loginPage.login(CUSTOMER.email, CUSTOMER.password);

    await expect(page).toHaveURL(/\/$/);
    await expect(bookingPage.bookingForm).toBeVisible();
    await expect(bookingPage.customerNameInput).toHaveValue(CUSTOMER.name);
    await expect(bookingPage.customerEmailInput).toHaveValue(CUSTOMER.email);
  });

  test('E2E-UI-003 [R01] Khách hàng đặt lịch hẹn, xem trong My Schedules và hủy lịch', async ({ page }) => {
    const loginPage = new LoginPage(page);
    const bookingPage = new HomeBookingPage(page);
    const mySchedulesPage = new MySchedulesPage(page);

    await loginPage.goto();
    await loginPage.login(CUSTOMER.email, CUSTOMER.password);
    await expect(bookingPage.bookingForm).toBeVisible();

    await bookingPage.selectFirstBarber();
    await bookingPage.selectFirstService();
    const targetDate = bookingPage.getNextWorkingDate(6);
    await bookingPage.selectDateAndWaitSlots(targetDate);
    await bookingPage.selectFirstAvailableSlot();
    await bookingPage.fillNotes('Playwright E2E UI test booking');
    await bookingPage.submitBooking();

    await expect(bookingPage.feedbackAlert).toHaveClass(/alert-success/);

    await mySchedulesPage.goto();
    await expect(mySchedulesPage.pendingCards.first()).toBeVisible();
    await expect(mySchedulesPage.pendingCards.first()).toContainText('Chờ xác nhận');

    await mySchedulesPage.cancelFirstPendingBooking();
    await expect(mySchedulesPage.successAlert).toBeVisible();
  });

  test('E2E-UI-004 [R03] Xem danh sách mã giảm giá và chặn mã không hợp lệ khi đặt lịch', async ({ page }) => {
    const promoPage = new PromoCodesPage(page);
    await promoPage.goto();
    await expect(promoPage.heading).toContainText('Mã giảm giá đang hoạt động');
    const rowCount = await promoPage.getPromoRowCount();
    expect(rowCount).toBeGreaterThanOrEqual(1);

    const loginPage = new LoginPage(page);
    const bookingPage = new HomeBookingPage(page);
    await loginPage.goto();
    await loginPage.login(CUSTOMER.email, CUSTOMER.password);
    await expect(bookingPage.bookingForm).toBeVisible();

    await bookingPage.selectFirstBarber();
    await bookingPage.selectFirstService();
    const targetDate = bookingPage.getNextWorkingDate(8);
    await bookingPage.selectDateAndWaitSlots(targetDate);
    await bookingPage.selectFirstAvailableSlot();
    await bookingPage.fillPromoCode('MA_KHONG_TON_TAI_E2E');
    await bookingPage.submitBooking();

    await expect(bookingPage.feedbackAlert).toHaveClass(/alert-danger/);
  });

  test('E2E-UI-005 [R04] Trang Khách hàng thân thiết hiển thị điểm và đủ 4 hạng thành viên', async ({ page }) => {
    const loginPage = new LoginPage(page);
    const loyaltyPage = new LoyaltyPage(page);

    await loginPage.goto();
    await loginPage.login(CUSTOMER.email, CUSTOMER.password);
    await expect(page).toHaveURL(/\/$/);

    await loyaltyPage.goto();
    await expect(loyaltyPage.heading).toContainText('Chương trình khách hàng thân thiết');
    await expect(loyaltyPage.currentPoints).toBeVisible();
    await expect(loyaltyPage.tierRows).toHaveCount(4);

    const tierTableText = await page.locator('table.table-bordered').textContent();
    expect(tierTableText).toContain('Đồng');
    expect(tierTableText).toContain('0 điểm');
    expect(tierTableText).toContain('Bạc');
    expect(tierTableText).toContain('200 điểm');
    expect(tierTableText).toContain('Vàng');
    expect(tierTableText).toContain('400 điểm');
    expect(tierTableText).toContain('Bạch kim');
    expect(tierTableText).toContain('700 điểm');
  });

  test('E2E-UI-006 [R06] Phân quyền RBAC: chặn Customer vào Admin/Barber và Admin vào được Dashboard', async ({ browser }) => {
    // 1. Phiên Customer bị chặn khỏi /admin/dashboard và /barber/dashboard
    const customerContext = await browser.newContext();
    const customerPage = await customerContext.newPage();
    const customerLogin = new LoginPage(customerPage);

    await customerLogin.goto();
    await customerLogin.login(CUSTOMER.email, CUSTOMER.password);
    await expect(customerPage).toHaveURL(/\/$/);

    await customerPage.goto('/admin/dashboard');
    await expect(customerPage).not.toHaveURL(/\/admin\/dashboard/);

    const barberRes = await customerPage.goto('/barber/dashboard');
    expect(barberRes?.status()).toBe(403);
    await customerContext.close();

    // 2. Phiên Admin đăng nhập thành công và xem đủ 4 thẻ thống kê Dashboard
    const adminContext = await browser.newContext();
    const adminPage = await adminContext.newPage();
    const adminLogin = new LoginPage(adminPage);
    const dashboardPage = new AdminDashboardPage(adminPage);

    await adminLogin.goto();
    await adminLogin.login(ADMIN.email, ADMIN.password);
    await expect(adminPage).toHaveURL(/\/dashboard|\/admin\/dashboard/);

    await dashboardPage.goto();
    await expect(dashboardPage.statCards).toHaveCount(4);
    await expect(adminPage.locator('body')).toContainText('Tổng lịch hẹn');
    await expect(adminPage.locator('body')).toContainText('Đang chờ');
    await expect(adminPage.locator('body')).toContainText('Barber');
    await expect(adminPage.locator('body')).toContainText('Dịch vụ');
    await adminContext.close();
  });
});
