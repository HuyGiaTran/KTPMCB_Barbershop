<?php

namespace CourseTests\Unit;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Invoice;
use App\Models\LoyaltyProgram;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kiểm thử hồi quy (Regression / Retest) cho các lỗi thật đã báo cáo trên GitHub Issues:
 * - Issue #5 (TC-PAY-012): Chặn Admin duyệt khoản cọc đã bị hủy (cancelled) hoặc thất bại (failed).
 * - Issue #6 (TC-PAY-025): Callback VNPAY bắt buộc đối khớp vnp_Amount trước khi chốt hóa đơn.
 */
class PaymentRegressionTest extends TestCase
{
    use RefreshDatabase;

    private const DUMMY_TMN_CODE = 'TEST_TMN_DEMO';
    private const DUMMY_HASH_SECRET = 'TEST_ONLY_DUMMY_HASH_SECRET_KEY_123456';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.vnpay', [
            'tmn_code' => self::DUMMY_TMN_CODE,
            'hash_secret' => self::DUMMY_HASH_SECRET,
            'payment_url' => 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
            'return_url' => 'http://127.0.0.1:8001/api/vnpay/callback',
            'ipn_url' => 'http://127.0.0.1:8001/api/vnpay/ipn',
            'version' => '2.1.0',
            'order_type' => 'other',
            'locale' => 'vn',
            'expire_minutes' => 15,
        ]);
    }

    public function test_issue_5_admin_cannot_confirm_cancelled_or_failed_deposit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['cancelled' => 'cancelled', 'failed' => 'pending'] as $paymentStatus => $apptStatus) {
            [$customer, $appointment, $payment] = $this->createDepositContext($apptStatus, $paymentStatus);

            $response = $this->from(route('admin.payments.index'))
                ->actingAs($admin)
                ->patch(route('admin.payments.confirmDeposit', $payment), [
                    'transaction_reference' => 'FAKE-REF-'.$paymentStatus,
                ]);

            $response->assertRedirect(route('admin.payments.index'));
            $response->assertSessionHas('error', 'Không thể xác nhận khoản cọc đã bị hủy hoặc đã thất bại.');

            $this->assertSame($paymentStatus, $payment->fresh()->status);
            $this->assertSame($apptStatus, $appointment->fresh()->status);
            $this->assertSame('unpaid', $appointment->fresh()->deposit_status);
        }
    }

    public function test_issue_6_vnpay_callback_rejects_underpaid_amount(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'name' => 'Barber CB',
            'phone' => '0900008899',
            'bio' => 'Callback regression test',
            'is_active' => true,
        ]);
        $service = Service::create([
            'name' => 'Cat toc CB',
            'description' => 'Desc',
            'price' => 199000,
            'duration_minutes' => 45,
            'barber_id' => $barber->id,
        ]);
        $appointment = Appointment::create([
            'user_id' => $customer->id,
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'booking_reference' => 'BKG-REG-006',
            'booking_sequence' => 1,
            'is_booking_primary' => true,
            'appointment_date' => now()->toDateString(),
            'appointment_time' => '10:00',
            'status' => 'completed',
            'deposit_amount' => 0,
            'deposit_status' => 'unpaid',
        ]);
        $invoice = $appointment->invoice()->firstOrFail();
        $payment = Payment::create([
            'user_id' => $customer->id,
            'appointment_id' => $appointment->id,
            'invoice_id' => $invoice->id,
            'booking_reference' => $appointment->booking_reference,
            'payment_type' => 'invoice',
            'gateway' => 'vnpay',
            'amount' => 199000,
            'status' => 'pending',
            'gateway_txn_ref' => 'INV20261222010101REG006',
            'expires_at' => now()->addMinutes(15),
        ]);

        $params = [
            'vnp_TmnCode' => self::DUMMY_TMN_CODE,
            'vnp_Amount' => '100000', // 1.000đ thay vì 199.000đ
            'vnp_TxnRef' => $payment->gateway_txn_ref,
            'vnp_TransactionNo' => 'VN111000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ];
        ksort($params);
        $hashData = collect($params)
            ->map(fn ($v, $k) => urlencode((string) $k).'='.urlencode((string) $v))
            ->implode('&');
        $params['vnp_SecureHash'] = hash_hmac('sha512', $hashData, self::DUMMY_HASH_SECRET);

        $response = $this->getJson('/api/vnpay/callback?'.http_build_query($params));

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Số tiền thanh toán VNPAY không khớp với đơn hàng.',
            ]);

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('unpaid', $invoice->fresh()->payment_status);
        $this->assertSame(0, (int) (LoyaltyProgram::query()->where('user_id', $customer->id)->value('points') ?? 0));
    }

    /**
     * @return array{0: User, 1: Appointment, 2: Payment}
     */
    private function createDepositContext(string $apptStatus, string $paymentStatus): array
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'name' => 'Barber Reg',
            'phone' => '090000'.random_int(1000, 9999),
            'bio' => 'Regression barber',
            'is_active' => true,
        ]);
        $service = Service::create([
            'name' => 'Dich vu Reg',
            'description' => 'Desc',
            'price' => 100000,
            'duration_minutes' => 30,
            'barber_id' => $barber->id,
        ]);
        $ref = 'BKG-REG-'.strtoupper($paymentStatus).random_int(10, 99);
        $appointment = Appointment::create([
            'user_id' => $customer->id,
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'booking_reference' => $ref,
            'booking_sequence' => 1,
            'is_booking_primary' => true,
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_time' => '11:00',
            'status' => $apptStatus,
            'deposit_amount' => 50000,
            'deposit_status' => 'unpaid',
        ]);
        $payment = Payment::create([
            'user_id' => $customer->id,
            'appointment_id' => $appointment->id,
            'booking_reference' => $ref,
            'payment_type' => 'deposit',
            'gateway' => 'bank_transfer',
            'amount' => 50000,
            'status' => $paymentStatus,
            'gateway_txn_ref' => 'DEP'.now()->format('YmdHis').random_int(1000, 9999),
            'expires_at' => now()->addMinutes(15),
        ]);

        return [$customer, $appointment, $payment];
    }
}
