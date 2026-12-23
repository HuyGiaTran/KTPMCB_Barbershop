/**
 * Page Object: Trang danh sách Mã giảm giá công khai (/promo-codes)
 */
class PromoCodesPage {
  /**
   * @param {import('@playwright/test').Page} page
   */
  constructor(page) {
    this.page = page;
    this.heading = page.locator('.card-header h4');
    this.promoRows = page.locator('table tbody tr');
    this.copyButtons = page.locator('.copy-btn');
  }

  async goto() {
    await this.page.goto('/promo-codes');
  }

  async getPromoRowCount() {
    return await this.promoRows.count();
  }
}

module.exports = { PromoCodesPage };
