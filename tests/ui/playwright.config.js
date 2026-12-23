const { defineConfig } = require('@playwright/test');

/**
 * Cấu hình Playwright E2E cho ứng dụng BarberShop (COMP1307 - Nhóm 04).
 * Mặc định chạy trên Google Chrome cài sẵn (channel: 'chrome').
 * Trên CI Linux không có Chrome hệ thống, truyền PW_CHANNEL="" để dùng Chromium của Playwright.
 */
const channel = Object.prototype.hasOwnProperty.call(process.env, 'PW_CHANNEL')
  ? (process.env.PW_CHANNEL || undefined)
  : 'chrome';

module.exports = defineConfig({
  testDir: './specs',
  timeout: 30000,
  expect: {
    timeout: 8000,
  },
  workers: 1,
  fullyParallel: false,
  retries: 0,
  reporter: [
    ['list'],
    ['html', { outputFolder: 'playwright-report', open: 'never' }],
  ],
  use: {
    baseURL: process.env.BASE_URL || 'http://127.0.0.1:8000',
    channel,
    headless: true,
    viewport: { width: 1280, height: 800 },
    screenshot: 'only-on-failure',
    trace: 'retain-on-failure',
  },
});
