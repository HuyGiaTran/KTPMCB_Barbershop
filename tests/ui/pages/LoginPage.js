/**
 * Page Object: Trang Đăng nhập (/login)
 */
class LoginPage {
  /**
   * @param {import('@playwright/test').Page} page
   */
  constructor(page) {
    this.page = page;
    this.emailInput = page.locator('#email');
    this.passwordInput = page.locator('#password');
    this.submitButton = page.locator('#loginBtn');
    this.togglePasswordButton = page.locator('#togglePassword');
    this.errorAlert = page.locator('.alert-danger');
  }

  async goto() {
    await this.page.goto('/login');
  }

  async login(email, password) {
    await this.emailInput.fill(email);
    await this.passwordInput.fill(password);
    await this.submitButton.click();
  }

  async getErrorText() {
    await this.errorAlert.waitFor({ state: 'visible' });
    return (await this.errorAlert.textContent())?.trim() || '';
  }
}

module.exports = { LoginPage };
