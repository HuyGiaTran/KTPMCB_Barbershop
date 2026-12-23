/**
 * Page Object: Trang Lịch hẹn của tôi (/my/appointments)
 */
class MySchedulesPage {
  /**
   * @param {import('@playwright/test').Page} page
   */
  constructor(page) {
    this.page = page;
    this.scheduleCards = page.locator('.schedule-card');
    this.pendingCards = page.locator('.schedule-card.pending');
    this.cancelButtons = page.locator('.btn-danger-soft');
    this.successAlert = page.locator('.alert-success');
    this.logoutButton = page.locator('form[action*="/logout"] button[type="submit"]');
  }

  async goto() {
    await this.page.goto('/my/appointments');
  }

  async cancelFirstPendingBooking() {
    const firstPending = this.pendingCards.first();
    await firstPending.waitFor({ state: 'visible' });
    this.page.once('dialog', async (dialog) => {
      await dialog.accept();
    });
    await firstPending.locator('.btn-danger-soft').click();
    await this.successAlert.waitFor({ state: 'visible', timeout: 10000 });
  }

  async logout() {
    await this.logoutButton.click();
  }
}

module.exports = { MySchedulesPage };
