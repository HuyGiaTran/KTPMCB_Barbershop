<?php

namespace CourseTests\Unit;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\PromoCode;
use App\Models\Service;
use App\Models\User;
use App\Services\PromoCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Kiểm thử hộp trắng (Basis Path + MC/DC + EP/BVA) cho PromoCodeService::validateAndApply().
 * Tham chiếu: docs/PhanTichHopTrang_Huy.md (CFG N1–N17, V(G) = 8, V_ext(G) = 13).
 */
class PromoCodeServiceWhiteBoxTest extends TestCase
{
    use RefreshDatabase;

    private PromoCodeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PromoCodeService();
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string, 2: float, 3: string, 4: bool, 5: float, 6: string}>
     */
    public static function basisAndMcdcProvider(): array
    {
        return [
            // --- 8 Basis Paths (P1–P8) ---
            'basis_p1_nonexistent_code' => [
                [],
                'NOTEXIST',
                100000.0,
                'none',
                false,
                0.0,
                'Mã giảm giá không tồn tại.',
            ],
            'basis_p2_inactive_code' => [
                ['code' => 'INACTIVE10', 'is_active' => false, 'discount_type' => 'fixed', 'discount_value' => 10000],
                'INACTIVE10',
                100000.0,
                'none',
                false,
                0.0,
                'Mã giảm giá đã bị vô hiệu hoá.',
            ],
            'basis_p3_not_started_yet' => [
                ['code' => 'FUTURE10', 'is_active' => true, 'starts_at_days' => 2, 'discount_type' => 'fixed', 'discount_value' => 10000],
                'FUTURE10',
                100000.0,
                'none',
                false,
                0.0,
                'Mã giảm giá chưa đến hạn sử dụng.',
            ],
            'basis_p4_expired_code' => [
                ['code' => 'EXPIRED10', 'is_active' => true, 'starts_at_days' => -5, 'expires_at_days' => -1, 'discount_type' => 'fixed', 'discount_value' => 10000],
                'EXPIRED10',
                100000.0,
                'none',
                false,
                0.0,
                'Mã giảm giá đã hết hạn.',
            ],
            'basis_p5_usage_limit_reached' => [
                ['code' => 'LIMITOUT', 'is_active' => true, 'usage_limit' => 5, 'used_count' => 5, 'discount_type' => 'fixed', 'discount_value' => 15000],
                'LIMITOUT',
                100000.0,
                'none',
                false,
                0.0,
                'Mã giảm giá đã hết lượt sử dụng.',
            ],
            'basis_p6_below_min_order_amount' => [
                ['code' => 'MIN200K', 'is_active' => true, 'min_order_amount' => 200000, 'discount_type' => 'fixed', 'discount_value' => 20000],
                'MIN200K',
                199999.0,
                'none',
                false,
                0.0,
                'Đơn hàng chưa đạt giá trị tối thiểu 200.000đ.',
            ],
            'basis_p7_user_already_used_code' => [
                ['code' => 'ONCEONLY', 'is_active' => true, 'discount_type' => 'fixed', 'discount_value' => 20000],
                'ONCEONLY',
                100000.0,
                'used_confirmed',
                false,
                0.0,
                'Bạn đã sử dụng mã giảm giá này trước đây. Mỗi khách hàng chỉ được dùng 1 lần.',
            ],
            'basis_p8_valid_code_applied' => [
                ['code' => 'VALID20', 'is_active' => true, 'discount_type' => 'fixed', 'discount_value' => 20000],
                'VALID20',
                100000.0,
                'none',
                true,
                20000.0,
                'Áp dụng mã giảm giá thành công!',
            ],

            // --- MC/DC Independence Cases (N6, N8, N10, N12, N14) ---
            'mcdc_n6_starts_at_in_past' => [
                ['code' => 'PASTSTART', 'is_active' => true, 'starts_at_days' => -1, 'discount_type' => 'fixed', 'discount_value' => 10000],
                'PASTSTART',
                100000.0,
                'none',
                true,
                10000.0,
                'Áp dụng mã giảm giá thành công!',
            ],
            'mcdc_n6_starts_at_null' => [
                ['code' => 'NOSTART', 'is_active' => true, 'starts_at_days' => null, 'discount_type' => 'fixed', 'discount_value' => 10000],
                'NOSTART',
                100000.0,
                'none',
                true,
                10000.0,
                'Áp dụng mã giảm giá thành công!',
            ],
            'mcdc_n8_expires_at_in_future' => [
                ['code' => 'FUTEXP', 'is_active' => true, 'expires_at_days' => 2, 'discount_type' => 'fixed', 'discount_value' => 12000],
                'FUTEXP',
                100000.0,
                'none',
                true,
                12000.0,
                'Áp dụng mã giảm giá thành công!',
            ],
            'mcdc_n8_expires_at_null' => [
                ['code' => 'NOEXP', 'is_active' => true, 'expires_at_days' => null, 'discount_type' => 'fixed', 'discount_value' => 12000],
                'NOEXP',
                100000.0,
                'none',
                true,
                12000.0,
                'Áp dụng mã giảm giá thành công!',
            ],
            'mcdc_n10_usage_below_limit' => [
                ['code' => 'BELOWLIM', 'is_active' => true, 'usage_limit' => 10, 'used_count' => 3, 'discount_type' => 'fixed', 'discount_value' => 15000],
                'BELOWLIM',
                100000.0,
                'none',
                true,
                15000.0,
                'Áp dụng mã giảm giá thành công!',
            ],
            'mcdc_n10_usage_limit_zero_unlimited' => [
                ['code' => 'UNLIM', 'is_active' => true, 'usage_limit' => 0, 'used_count' => 5, 'discount_type' => 'fixed', 'discount_value' => 15000],
                'UNLIM',
                100000.0,
                'none',
                true,
                15000.0,
                'Áp dụng mã giảm giá thành công!',
            ],
            'mcdc_n12_amount_equals_min_boundary' => [
                ['code' => 'EXACTMIN', 'is_active' => true, 'min_order_amount' => 200000, 'discount_type' => 'fixed', 'discount_value' => 20000],
                'EXACTMIN',
                200000.0,
                'none',
                true,
                20000.0,
                'Áp dụng mã giảm giá thành công!',
            ],
            'mcdc_n12_min_order_null' => [
                ['code' => 'NOMIN', 'is_active' => true, 'min_order_amount' => null, 'discount_type' => 'fixed', 'discount_value' => 5000],
                'NOMIN',
                10000.0,
                'none',
                true,
                5000.0,
                'Áp dụng mã giảm giá thành công!',
            ],
            'mcdc_n14_user_only_cancelled_booking' => [
                ['code' => 'REUSEOK', 'is_active' => true, 'discount_type' => 'fixed', 'discount_value' => 20000],
                'REUSEOK',
                100000.0,
                'used_cancelled',
                true,
                20000.0,
                'Áp dụng mã giảm giá thành công!',
            ],

            // --- Chuẩn hóa mã & tính toán giảm giá ---
            'normalize_lowercase_and_whitespace' => [
                ['code' => 'SALE20', 'is_active' => true, 'discount_type' => 'percentage', 'discount_value' => 20, 'max_discount' => null],
                '  sale20  ',
                150000.0,
                'none',
                true,
                30000.0,
                'Áp dụng mã giảm giá thành công!',
            ],
            'percentage_capped_by_max_discount' => [
                ['code' => 'PCTCAP', 'is_active' => true, 'discount_type' => 'percentage', 'discount_value' => 50, 'max_discount' => 40000],
                'PCTCAP',
                200000.0,
                'none',
                true,
                40000.0,
                'Áp dụng mã giảm giá thành công!',
            ],
            'fixed_capped_by_order_amount' => [
                ['code' => 'FIXCAP', 'is_active' => true, 'discount_type' => 'fixed', 'discount_value' => 100000],
                'FIXCAP',
                60000.0,
                'none',
                true,
                60000.0,
                'Áp dụng mã giảm giá thành công!',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $promoSpec
     */
    #[DataProvider('basisAndMcdcProvider')]
    public function test_validate_and_apply_covers_basis_paths_and_mcdc(
        array $promoSpec,
        string $inputCode,
        float $orderAmount,
        string $userScenario,
        bool $expectedValid,
        float $expectedDiscount,
        string $expectedMessage
    ): void {
        if ($promoSpec !== []) {
            PromoCode::create([
                'code' => $promoSpec['code'],
                'discount_type' => $promoSpec['discount_type'] ?? 'fixed',
                'discount_value' => $promoSpec['discount_value'] ?? 10000,
                'min_order_amount' => $promoSpec['min_order_amount'] ?? null,
                'max_discount' => $promoSpec['max_discount'] ?? null,
                'usage_limit' => $promoSpec['usage_limit'] ?? 0,
                'used_count' => $promoSpec['used_count'] ?? 0,
                'starts_at' => array_key_exists('starts_at_days', $promoSpec) && $promoSpec['starts_at_days'] !== null
                    ? now()->addDays((int) $promoSpec['starts_at_days'])
                    : null,
                'expires_at' => array_key_exists('expires_at_days', $promoSpec) && $promoSpec['expires_at_days'] !== null
                    ? now()->addDays((int) $promoSpec['expires_at_days'])
                    : null,
                'is_active' => $promoSpec['is_active'] ?? true,
            ]);
        }

        $userId = null;
        if ($userScenario !== 'none') {
            $customer = User::factory()->create(['role' => 'customer']);
            $userId = $customer->id;
            $status = $userScenario === 'used_cancelled' ? 'cancelled' : 'confirmed';
            $this->createAppointmentWithPromo($customer, strtoupper(trim($inputCode)), $status);
        }

        $result = $this->service->validateAndApply($inputCode, $orderAmount, $userId);

        $this->assertSame($expectedValid, $result['valid']);
        $this->assertSame($expectedMessage, $result['message']);
        $this->assertEqualsWithDelta($expectedDiscount, (float) $result['discount'], 0.01);

        if ($expectedValid) {
            $this->assertSame($promoSpec['code'], $result['promo_code']);
            $this->assertSame($promoSpec['discount_type'] ?? 'fixed', $result['discount_type']);
            $this->assertEqualsWithDelta((float) ($promoSpec['discount_value'] ?? 10000), $result['discount_value'], 0.01);
        }
    }

    public function test_increment_usage_increases_used_count_by_one(): void
    {
        $promo = PromoCode::create([
            'code' => 'INC01',
            'discount_type' => 'fixed',
            'discount_value' => 10000,
            'usage_limit' => 5,
            'used_count' => 2,
            'is_active' => true,
        ]);

        $this->service->incrementUsage($promo);

        $this->assertSame(3, $promo->fresh()->used_count);
    }

    private function createAppointmentWithPromo(User $customer, string $promoCode, string $status): Appointment
    {
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'name' => 'Barber WB',
            'phone' => '0900001234',
            'bio' => 'White-box test barber',
            'is_active' => true,
        ]);
        $service = Service::create([
            'name' => 'Cat toc WB',
            'description' => 'Service WB',
            'price' => 100000,
            'duration_minutes' => 30,
            'barber_id' => $barber->id,
        ]);

        return Appointment::create([
            'user_id' => $customer->id,
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'booking_reference' => 'BKG-WB-'.random_int(1000, 9999),
            'booking_sequence' => 1,
            'is_booking_primary' => true,
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_time' => '09:00',
            'status' => $status,
            'deposit_amount' => 0,
            'deposit_status' => 'unpaid',
            'promo_code' => $promoCode,
        ]);
    }
}
