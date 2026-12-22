<?php

declare(strict_types=1);

namespace CourseTests\Unit;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\LeaveRequest;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class AppointmentTest extends TestCase
{
    use RefreshDatabase;

    private const DAY = '2030-01-07';
    private AppointmentService $sut;
    private User $customer;
    private Barber $barber;
    private Service $service;

    public function beforeRefreshingDatabase(): void
    {
        $db = $this->app->make('db')->connection();
        if (! $this->app->environment('testing') || $db->getDriverName() !== 'sqlite'
            || $db->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('AppointmentTest requires testing and SQLite :memory:.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = $this->app->make(AppointmentService::class);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->barber = Barber::create([
            'user_id' => User::factory()->create(['role' => 'barber'])->id,
            'name' => 'Test Khoa', 'phone' => '0900000020',
            'bio' => 'PHPUnit', 'is_active' => true,
        ]);
        $this->service = Service::create([
            'name' => 'Test 30', 'description' => 'Test', 'price' => 50000,
            'duration_minutes' => 30, 'barber_id' => $this->barber->id,
        ]);
        BarberSchedule::create([
            'barber_id' => $this->barber->id, 'specific_date' => null,
            'day_of_week' => Carbon::parse(self::DAY)->dayOfWeek,
            'start_time' => '08:00', 'end_time' => '22:00',
            'is_off' => false, 'is_available' => true,
        ]);
    }

    private function existing(string $start, int $minutes, string $status): Appointment
    {
        $this->service->update(['duration_minutes' => $minutes]);
        return Appointment::create([
            'user_id' => $this->customer->id, 'barber_id' => $this->barber->id,
            'service_id' => $this->service->id, 'appointment_date' => self::DAY,
            'appointment_time' => $start, 'status' => $status, 'notes' => 'Test',
        ]);
    }

    private function leave(string $status, string $from = self::DAY, string $to = self::DAY): LeaveRequest
    {
        return LeaveRequest::create([
            'barber_id' => $this->barber->id, 'recipient' => 'Manager',
            'applicant_name' => $this->barber->name, 'reason' => 'Test',
            'start_date' => $from, 'end_date' => $to, 'status' => $status,
            'leave_type' => 'full_day', 'start_time' => Carbon::parse($from.' 08:00'),
            'end_time' => Carbon::parse($to.' 22:00'),
        ]);
    }

    private static function csv(string $name): iterable
    {
        $f = fopen(__DIR__.'/../data/'.$name, 'rb');
        if ($f === false) {
            throw new \RuntimeException('Missing '.$name);
        }
        try {
            $header = fgetcsv($f, 0, ',', '"', '');
            while (($row = fgetcsv($f, 0, ',', '"', '')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                $data = array_combine($header, $row);
                yield $data['id'] => [$data];
            }
        } finally {
            fclose($f);
        }
    }

    public static function bookings(): iterable
    {
        yield from self::csv('booking.csv');
    }

    public static function leaves(): iterable
    {
        yield from self::csv('leave.csv');
    }

    #[DataProvider('bookings')]
    public function test_booking_overlap(array $row): void
    {
        $old = $row['old_start'] === '' ? null
            : $this->existing($row['old_start'], (int) $row['old_minutes'], $row['old_status']);
        $ignore = $row['ignore_old'] === '1' ? $old->id : null;
        $result = $this->sut->hasConflict($this->barber->id, self::DAY,
            $row['new_start'], (int) $row['new_minutes'], $ignore);
        self::assertSame($row['conflict'] === '1', $result, $row['id']);
    }

    #[DataProvider('leaves')]
    public function test_leave_dates_and_status(array $row): void
    {
        $this->leave($row['status'], $row['first_day'], $row['last_day']);
        $result = $this->sut->hasConflict($this->barber->id, $row['booking_day'], '10:00', 30);
        self::assertSame($row['blocked'] === '1', $result, $row['id']);
    }

    public function test_other_date_does_not_conflict(): void
    {
        $this->existing('10:00', 30, 'confirmed');
        self::assertFalse($this->sut->hasConflict($this->barber->id, '2030-01-08', '10:00', 30));
    }

    public function test_ignoring_one_booking_keeps_another_conflict(): void
    {
        $first = $this->existing('09:00', 30, 'confirmed');
        $this->existing('10:00', 30, 'confirmed');
        self::assertTrue($this->sut->hasConflict($this->barber->id, self::DAY, '10:00', 30, $first->id));
    }

    public function test_scan_continues_after_a_non_overlapping_booking(): void
    {
        $this->existing('08:00', 30, 'pending');
        $this->existing('10:00', 30, 'confirmed');
        self::assertTrue($this->sut->hasConflict($this->barber->id, self::DAY, '10:10', 20));
        self::assertFalse($this->sut->hasConflict($this->barber->id, self::DAY, '09:00', 30));
    }

    public function test_opening_and_closing_slots(): void
    {
        $slots = $this->sut->availableSlotsForDuration($this->barber->id, self::DAY, 30);
        self::assertSame('08:00', $slots[0]);
        self::assertContains('08:30', $slots);
        self::assertContains('21:00', $slots);
        self::assertSame('21:30', $slots[array_key_last($slots)]);
        self::assertNotContains('07:30', $slots);
        self::assertNotContains('22:00', $slots);
    }

    public function test_last_slot_with_one_minute_step(): void
    {
        foreach ([29 => true, 30 => true, 31 => false] as $minutes => $expected) {
            $slots = $this->sut->availableSlotsForDuration($this->barber->id, self::DAY, $minutes);
            self::assertSame($expected, in_array('21:30', $slots, true), "minutes=$minutes");
        }
    }

    public function test_duration_limit_of_slots_api(): void
    {
        $url = '/api/barbers/'.$this->barber->id.'/slots?date='.self::DAY.'&duration_minutes=';
        foreach ([0, 481] as $minutes) {
            $this->getJson($url.$minutes)->assertStatus(422)->assertJsonValidationErrors('duration_minutes');
        }
        foreach ([1, 2, 479, 480] as $minutes) {
            $this->getJson($url.$minutes)->assertOk()->assertJsonFragment(['success' => true]);
        }
    }

    public function test_api_rejects_even_a_free_hour_on_approved_day(): void
    {
        $this->leave('approved');
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/appointments', [
            'user_id' => $this->customer->id, 'barber_id' => $this->barber->id,
            'service_ids' => [$this->service->id], 'appointment_date' => self::DAY,
            'appointment_time' => '14:00', 'status' => 'pending', 'notes' => 'Test',
        ])->assertStatus(409)->assertJsonPath('error', 'barber_on_leave');
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_admin_approves_once_and_cannot_reject_again(): void
    {
        $request = $this->leave('pending');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(route('admin.leave_requests.approve', $request))->assertRedirect();
        self::assertSame('approved', $request->refresh()->status);
        $this->post(route('admin.leave_requests.reject', $request))->assertSessionHas('error');
        self::assertSame('approved', $request->refresh()->status);
        self::assertTrue($this->sut->hasConflict($this->barber->id, self::DAY, '10:00', 30));
    }

    public function test_admin_rejects_once_and_cannot_approve_again(): void
    {
        $request = $this->leave('pending');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(route('admin.leave_requests.reject', $request), ['rejection_reason' => 'Test'])->assertRedirect();
        self::assertSame('rejected', $request->refresh()->status);
        $this->post(route('admin.leave_requests.approve', $request))->assertSessionHas('error');
        self::assertSame('rejected', $request->refresh()->status);
        self::assertFalse($this->sut->hasConflict($this->barber->id, self::DAY, '10:00', 30));
    }
}
