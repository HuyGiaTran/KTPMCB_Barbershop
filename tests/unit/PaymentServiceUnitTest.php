<?php

namespace CourseTests\Unit;

use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Kiểm thử đơn vị tham số hóa cho PaymentService (chữ ký HMAC-SHA512 VNPAY,
 * kiểm tra trạng thái, đối khớp số tiền, phân tích mã tham chiếu, tạo URL thanh toán).
 * Chỉ dùng cấu hình giả lập non-secret trong bộ nhớ.
 */
class PaymentServiceUnitTest extends TestCase
{
    private const DUMMY_TMN_CODE = 'TEST_TMN_DEMO';
    private const DUMMY_HASH_SECRET = 'TEST_ONLY_DUMMY_HASH_SECRET_KEY_123456';
    private const DUMMY_PAYMENT_URL = 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html';

    private PaymentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.vnpay', [
            'tmn_code' => self::DUMMY_TMN_CODE,
            'hash_secret' => self::DUMMY_HASH_SECRET,
            'payment_url' => self::DUMMY_PAYMENT_URL,
            'return_url' => 'http://127.0.0.1:8001/api/vnpay/callback',
            'ipn_url' => 'http://127.0.0.1:8001/api/vnpay/ipn',
            'version' => '2.1.0',
            'order_type' => 'other',
            'locale' => 'vn',
            'expire_minutes' => 15,
        ]);

        $this->service = new PaymentService();
    }

    private function signPayload(array $params): array
    {
        ksort($params);
        $hashData = collect($params)
            ->map(fn ($v, $k) => urlencode((string) $k).'='.urlencode((string) $v))
            ->implode('&');
        $params['vnp_SecureHash'] = hash_hmac('sha512', $hashData, self::DUMMY_HASH_SECRET);

        return $params;
    }

    public function test_verify_response_accepts_valid_signature_and_ignores_non_vnp_params(): void
    {
        $payload = $this->signPayload([
            'vnp_TmnCode' => self::DUMMY_TMN_CODE,
            'vnp_Amount' => '19900000',
            'vnp_TxnRef' => 'INV104_20261222010203',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);
        $payload['utm_source'] = 'browser_redirect';
        $payload['custom_param'] = 'ignored';

        $this->assertTrue($this->service->verifyResponse($payload));
    }

    public function test_verify_response_rejects_tampered_and_missing_signature(): void
    {
        $payload = $this->signPayload([
            'vnp_TmnCode' => self::DUMMY_TMN_CODE,
            'vnp_Amount' => '19900000',
            'vnp_TxnRef' => 'INV104_20261222010203',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);

        // Missing hash
        $withoutHash = $payload;
        unset($withoutHash['vnp_SecureHash']);
        $this->assertFalse($this->service->verifyResponse($withoutHash));

        // Empty hash
        $emptyHash = $payload;
        $emptyHash['vnp_SecureHash'] = '';
        $this->assertFalse($this->service->verifyResponse($emptyHash));

        // Tampered amount with original hash
        $tamperedAmount = $payload;
        $tamperedAmount['vnp_Amount'] = '100000';
        $this->assertFalse($this->service->verifyResponse($tamperedAmount));

        // Tampered last character of hash
        $tamperedHash = $payload;
        $orig = $payload['vnp_SecureHash'];
        $tamperedHash['vnp_SecureHash'] = substr($orig, 0, -1).($orig[strlen($orig) - 1] === 'a' ? 'b' : 'a');
        $this->assertFalse($this->service->verifyResponse($tamperedHash));
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: bool}>
     */
    public static function paymentSuccessProvider(): array
    {
        return [
            'both_00_success' => [['vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00'], true],
            'cancelled_24_02' => [['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02'], false],
            'resp_00_status_02' => [['vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '02'], false],
            'resp_07_status_00' => [['vnp_ResponseCode' => '07', 'vnp_TransactionStatus' => '00'], false],
            'empty_payload' => [[], false],
        ];
    }

    /**
     * @param  array<string, string>  $payload
     */
    #[DataProvider('paymentSuccessProvider')]
    public function test_is_successful_payment(array $payload, bool $expected): void
    {
        $this->assertSame($expected, $this->service->isSuccessfulPayment($payload));
    }

    /**
     * @return array<string, array{0: float, 1: int, 2: bool}>
     */
    public static function amountMatchProvider(): array
    {
        return [
            'exact_match' => [199000.0, 19900000, true],
            'minus_1_vnd' => [199000.0, 19899900, false],
            'plus_1_vnd' => [199000.0, 19900100, false],
            'zero_amount' => [199000.0, 0, false],
            'deposit_50k_exact' => [50000.0, 5000000, true],
        ];
    }

    #[DataProvider('amountMatchProvider')]
    public function test_matches_amount_for_invoice_and_payment(float $amount, int $vnpAmount, bool $expected): void
    {
        $invoice = new Invoice(['total_amount' => $amount]);
        $payment = new Payment(['amount' => $amount]);

        $this->assertSame($expected, $this->service->matchesAmount($invoice, $vnpAmount));
        $this->assertSame($expected, $this->service->matchesPaymentAmount($payment, $vnpAmount));
    }

    /**
     * @return array<string, array{0: string, 1: ?int}>
     */
    public static function txnRefProvider(): array
    {
        return [
            'valid_invoice_ref' => ['INV104_20261222010203', 104],
            'deposit_ref_not_invoice' => ['DEP104_20261222010203', null],
            'missing_timestamp' => ['INV104', null],
            'malformed_random' => ['RANDOM_REF', null],
            'empty_string' => ['', null],
        ];
    }

    #[DataProvider('txnRefProvider')]
    public function test_resolve_invoice_id(string $txnRef, ?int $expectedId): void
    {
        $this->assertSame($expectedId, $this->service->resolveInvoiceId($txnRef));
    }

    public function test_create_payment_url_builds_signed_sandbox_url(): void
    {
        $invoice = new Invoice([
            'total_amount' => 199000,
            'appointment_id' => 28,
        ]);
        $invoice->id = 104;

        $url = $this->service->createPaymentUrl($invoice, [
            'bank_code' => 'NCB',
            'locale' => 'vn',
            'ip_addr' => '127.0.0.1',
        ]);

        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $query);

        $this->assertSame('sandbox.vnpaytest.vn', $parts['host'] ?? null);
        $this->assertSame(self::DUMMY_TMN_CODE, $query['vnp_TmnCode'] ?? null);
        $this->assertSame('19900000', $query['vnp_Amount'] ?? null);
        $this->assertStringStartsWith('INV104_', $query['vnp_TxnRef'] ?? '');
        $this->assertSame('NCB', $query['vnp_BankCode'] ?? null);
        $this->assertSame('vn', $query['vnp_Locale'] ?? null);
        $this->assertSame(128, strlen($query['vnp_SecureHash'] ?? ''));
        $this->assertTrue($this->service->verifyResponse($query));
    }

    public function test_create_payment_url_throws_when_config_incomplete(): void
    {
        config()->set('services.vnpay.hash_secret', '');

        $invoice = new Invoice(['total_amount' => 50000, 'appointment_id' => 1]);
        $invoice->id = 1;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('VNPAY configuration is incomplete.');

        $this->service->createPaymentUrl($invoice);
    }
}
