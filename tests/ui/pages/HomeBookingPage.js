/**
 * Page Object: Trang chủ & Form Đặt lịch hẹn (/#booking-section)
 */
class HomeBookingPage {
  /**
   * @param {import('@playwright/test').Page} page
   */
  constructor(page) {
    this.page = page;
    this.bookingForm = page.locator('#booking-form');
    this.customerNameInput = page.locator('#bb-name');
    this.customerEmailInput = page.locator('input[name="customer_email"]');
    this.barberSelect = page.locator('#bb-barber');
    this.serviceSelect = page.locator('#bb-service');
    this.dateInput = page.locator('#bb-date');
    this.timeSelect = page.locator('#bb-time');
    this.promoCodeInput = page.locator('#bb-promo');
    this.notesInput = page.locator('#bb-message');
    this.submitButton = page.locator('#booking-form button[type="submit"]');
    this.feedbackAlert = page.locator('#booking-feedback');
  }

  async goto() {
    await this.page.goto('/');
  }

  /**
   * Trả về chuỗi ngày YYYY-MM-DD trong tương lai, tự động né Chủ nhật
   * (theo BarberScheduleSeeder, thợ cắt tóc nghỉ ngày Chủ nhật).
   */
  getNextWorkingDate(daysAhead = 5) {
    const d = new Date();
    d.setDate(d.getDate() + daysAhead);
    if (d.getDay() === 0) {
      d.setDate(d.getDate() + 1);
    }
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  }

  async selectFirstBarber() {
    const options = this.barberSelect.locator('option');
    const count = await options.count();
    for (let i = 0; i < count; i++) {
      const value = await options.nth(i).getAttribute('value');
      if (value) {
        await this.barberSelect.selectOption(value);
        return value;
      }
    }
    throw new Error('Không tìm thấy barber nào trong #bb-barber.');
  }

  async selectFirstService() {
    const options = this.serviceSelect.locator('option');
    const count = await options.count();
    for (let i = 0; i < count; i++) {
      const opt = options.nth(i);
      const value = await opt.getAttribute('value');
      const isDisabled = await opt.isDisabled();
      const isHidden = await opt.getAttribute('hidden');
      if (value && !isDisabled && isHidden === null) {
        await this.serviceSelect.selectOption([value]);
        return value;
      }
    }
    throw new Error('Không tìm thấy dịch vụ hợp lệ trong #bb-service.');
  }

  async selectDateAndWaitSlots(dateStr) {
    await this.dateInput.fill(dateStr);
    await this.dateInput.dispatchEvent('change');
    // Chờ API /api/barbers/{id}/slots trả về danh sách khung giờ trống
    await this.page.waitForFunction(() => {
      const sel = document.getElementById('bb-time');
      if (!sel || sel.disabled) return false;
      return Array.from(sel.options).some((opt) => opt.value !== '');
    }, { timeout: 10000 });
  }

  async selectFirstAvailableSlot() {
    const options = this.timeSelect.locator('option');
    const count = await options.count();
    for (let i = 0; i < count; i++) {
      const value = await options.nth(i).getAttribute('value');
      if (value) {
        await this.timeSelect.selectOption(value);
        return value;
      }
    }
    throw new Error('Không tìm thấy khung giờ trống trong #bb-time.');
  }

  async fillPromoCode(code) {
    await this.promoCodeInput.fill(code);
  }

  async fillNotes(text) {
    await this.notesInput.fill(text);
  }

  async submitBooking() {
    await this.submitButton.click();
    await this.feedbackAlert.waitFor({ state: 'visible', timeout: 10000 });
  }
}

module.exports = { HomeBookingPage };
