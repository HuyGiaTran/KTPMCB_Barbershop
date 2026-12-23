/**
 * Page Object: Trang Khách hàng thân thiết (/my/loyalty)
 */
class LoyaltyPage {
  /**
   * @param {import('@playwright/test').Page} page
   */
  constructor(page) {
    this.page = page;
    this.heading = page.locator('.card-header h4');
    this.currentPoints = page.locator('.display-4');
    this.tierRows = page.locator('table.table-bordered tbody tr');
  }

  async goto() {
    await this.page.goto('/my/loyalty');
  }
}

module.exports = { LoyaltyPage };
