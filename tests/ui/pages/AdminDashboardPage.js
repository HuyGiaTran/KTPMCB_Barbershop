/**
 * Page Object: Trang Tổng quan Quản trị (/admin/dashboard)
 */
class AdminDashboardPage {
  /**
   * @param {import('@playwright/test').Page} page
   */
  constructor(page) {
    this.page = page;
    this.statCards = page.locator('.stat-card');
    this.statNumbers = page.locator('.stat-number');
  }

  async goto() {
    await this.page.goto('/admin/dashboard');
  }
}

module.exports = { AdminDashboardPage };
