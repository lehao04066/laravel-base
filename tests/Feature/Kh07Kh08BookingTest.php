<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtPricingRule;
use App\Models\OperatingHour;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueHoliday;
use App\Services\BookingService;
use Carbon\Carbon;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Kh07Kh08BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Venue $venue;
    private Court $court1;
    private Court $court2;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-17 10:00:00'));

        $this->customer = User::create([
            'name' => 'Khách KH07 KH08',
            'email' => 'kh07-kh08@gosport.test',
            'phone' => '0900000007',
            'password' => 'password',
            'role' => 'client',
        ]);

        $this->venue = Venue::create([
            'owner_id' => $this->customer->id,
            'name' => 'Cụm sân kiểm thử KH07 KH08',
            'slug' => 'cum-san-kiem-thu-kh07-kh08',
            'address' => 'Hà Nội',
            'district' => 'Cầu Giấy',
            'city' => 'Hà Nội',
            'phone' => '0240000000',
            'opening_time' => '06:00:00',
            'closing_time' => '23:00:00',
            'slot_duration_minutes' => 60,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        for ($day = 0; $day <= 6; $day++) {
            OperatingHour::create([
                'venue_id' => $this->venue->id,
                'day_of_week' => $day,
                'open_time' => '06:00:00',
                'close_time' => '23:00:00',
                'is_closed' => false,
            ]);
        }

        CourtPricingRule::create([
            'venue_id' => $this->venue->id,
            'name' => 'Giá thường',
            'day_type' => 'weekday',
            'start_time' => '06:00:00',
            'end_time' => '17:00:00',
            'price_per_hour' => 100000,
            'is_peak' => false,
        ]);
        CourtPricingRule::create([
            'venue_id' => $this->venue->id,
            'name' => 'Giờ cao điểm',
            'day_type' => 'weekday',
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
            'price_per_hour' => 200000,
            'is_peak' => true,
        ]);
        CourtPricingRule::create([
            'venue_id' => $this->venue->id,
            'name' => 'Cuối tuần',
            'day_type' => 'weekend',
            'start_time' => '06:00:00',
            'end_time' => '23:00:00',
            'price_per_hour' => 180000,
            'is_peak' => true,
        ]);
        CourtPricingRule::create([
            'venue_id' => $this->venue->id,
            'name' => 'Ngày lễ',
            'day_type' => 'holiday',
            'start_time' => '06:00:00',
            'end_time' => '23:00:00',
            'price_per_hour' => 300000,
            'is_peak' => true,
        ]);

        $this->court1 = Court::create([
            'venue_id' => $this->venue->id,
            'court_number' => 1,
            'name' => 'Sân kiểm thử 1',
            'is_active' => true,
        ]);
        $this->court2 = Court::create([
            'venue_id' => $this->venue->id,
            'court_number' => 2,
            'name' => 'Sân kiểm thử 2',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_kh07_allows_child_court_and_consecutive_slots(): void
    {
        $booking = app(BookingService::class)->createBooking(
            $this->customer,
            $this->venue,
            '2026-12-18',
            [
                ['court_id' => $this->court1->id, 'start_time' => '18:00', 'end_time' => '19:00'],
                ['court_id' => $this->court1->id, 'start_time' => '19:00', 'end_time' => '20:00'],
            ],
            null,
            null,
            'cash',
            'full'
        );

        $this->assertInstanceOf(Booking::class, $booking);
        $this->assertCount(2, $booking->items);
        $this->assertSame(400000.0, (float) $booking->final_amount);
        $this->assertSame(200000.0, (float) $booking->items->first()->amount);
        $this->assertSame(200000.0, (float) $booking->items->last()->amount);
    }

    public function test_kh07_rejects_gaps_past_slots_outside_hours_and_over_maximum(): void
    {
        $service = app(BookingService::class);

        $this->expectExceptionMessage('phải được chọn liên tiếp');
        $service->createBooking(
            $this->customer,
            $this->venue,
            '2026-12-18',
            [
                ['court_id' => $this->court2->id, 'start_time' => '08:00', 'end_time' => '09:00'],
                ['court_id' => $this->court2->id, 'start_time' => '10:00', 'end_time' => '11:00'],
            ],
            null,
            null,
            'cash',
            'full'
        );
    }

    public function test_kh07_rejects_five_hours_on_one_court(): void
    {
        $slots = [];
        for ($hour = 6; $hour < 11; $hour++) {
            $slots[] = [
                'court_id' => $this->court2->id,
                'start_time' => sprintf('%02d:00', $hour),
                'end_time' => sprintf('%02d:00', $hour + 1),
            ];
        }

        $this->expectExceptionMessage('tối đa 4 giờ');
        app(BookingService::class)->createBooking(
            $this->customer,
            $this->venue,
            '2026-12-18',
            $slots,
            null,
            null,
            'cash',
            'full'
        );
    }

    public function test_venue_minimum_duration_policy_is_enforced(): void
    {
        $this->venue->update(['minimum_booking_minutes' => 120]);

        $this->expectExceptionMessage('tối thiểu của cụm sân là 120 phút');
        app(BookingService::class)->createBooking(
            $this->customer,
            $this->venue->fresh(),
            '2026-12-18',
            [['court_id' => $this->court1->id, 'start_time' => '11:00', 'end_time' => '12:00']],
            null,
            null,
            'cash',
            'full'
        );
    }

    public function test_venue_maximum_advance_policy_is_enforced(): void
    {
        $this->venue->update(['maximum_advance_days' => 1]);

        $this->expectExceptionMessage('chỉ nhận đặt trước tối đa 1 ngày');
        app(BookingService::class)->createBooking(
            $this->customer,
            $this->venue->fresh(),
            '2026-12-19',
            [['court_id' => $this->court1->id, 'start_time' => '11:00', 'end_time' => '12:00']],
            null,
            null,
            'cash',
            'full'
        );
    }

    public function test_qs05_customer_booking_flow_applies_venue_minimum_and_advance_limit(): void
    {
        $this->venue->update([
            'minimum_booking_minutes' => 120,
            'maximum_advance_days' => 1,
        ]);

        $this->actingAs($this->customer)
            ->get(route('venues.show', ['slug' => $this->venue->slug, 'date' => '2026-12-20']))
            ->assertOk()
            ->assertSee('max="2026-12-18"', false)
            ->assertSee('Ngày bạn chọn vượt giới hạn đặt trước')
            ->assertSee('Đặt tối thiểu 120 phút mỗi sân.');

        $basePayload = [
            'venue_id' => $this->venue->id,
            'booking_date' => '2026-12-18',
            'payment_method' => 'cash',
            'payment_mode' => 'full',
        ];
        $this->post(route('booking.submit'), $basePayload + [
            'slots' => [['court_id' => $this->court1->id, 'start_time' => '11:00', 'end_time' => '12:00']],
        ])->assertSessionHas('error', 'Thời lượng đặt tối thiểu của cụm sân là 120 phút.');
        $this->assertDatabaseCount('bookings', 0);

        $this->post(route('booking.submit'), $basePayload + [
            'slots' => [
                ['court_id' => $this->court1->id, 'start_time' => '11:00', 'end_time' => '12:00'],
                ['court_id' => $this->court1->id, 'start_time' => '12:00', 'end_time' => '13:00'],
            ],
        ])->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'user_id' => $this->customer->id,
            'venue_id' => $this->venue->id,
            'booking_date' => '2026-12-18 00:00:00',
        ]);

        $this->post(route('booking.submit'), array_merge($basePayload, [
            'booking_date' => '2026-12-19',
            'slots' => [
                ['court_id' => $this->court2->id, 'start_time' => '11:00', 'end_time' => '12:00'],
                ['court_id' => $this->court2->id, 'start_time' => '12:00', 'end_time' => '13:00'],
            ],
        ]))->assertSessionHas('error', 'Cụm sân chỉ nhận đặt trước tối đa 1 ngày.');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_kh07_rejects_past_and_outside_operating_hours(): void
    {
        $service = app(BookingService::class);

        try {
            $service->createBooking(
                $this->customer,
                $this->venue,
                '2026-12-17',
                [['court_id' => $this->court1->id, 'start_time' => '09:00', 'end_time' => '10:00']],
                null,
                null,
                'cash',
                'full'
            );
            $this->fail('Khung giờ đã qua phải bị từ chối.');
        } catch (Exception $exception) {
            $this->assertStringContainsString('đã qua', $exception->getMessage());
        }

        try {
            $service->createBooking(
                $this->customer,
                $this->venue,
                '2026-12-18',
                [['court_id' => $this->court1->id, 'start_time' => '04:00', 'end_time' => '05:00']],
                null,
                null,
                'cash',
                'full'
            );
            $this->fail('Khung giờ ngoài giờ mở cửa phải bị từ chối.');
        } catch (Exception $exception) {
            $this->assertStringContainsString('ngoài giờ mở cửa', $exception->getMessage());
        }
    }

    public function test_kh08_splits_weekday_peak_weekend_and_holiday_prices_correctly(): void
    {
        $service = app(BookingService::class);

        $weekdayBooking = $service->createBooking(
            $this->customer,
            $this->venue,
            '2026-12-18',
            [
                ['court_id' => $this->court1->id, 'start_time' => '16:00', 'end_time' => '17:00'],
                ['court_id' => $this->court1->id, 'start_time' => '17:00', 'end_time' => '18:00'],
            ],
            null,
            null,
            'cash',
            'full'
        );
        $this->assertSame(300000.0, (float) $weekdayBooking->final_amount);
        $this->assertSame([100000.0, 200000.0], $weekdayBooking->items->sortBy('start_time')->pluck('amount')->map(fn ($amount) => (float) $amount)->values()->all());

        $weekendBooking = $service->createBooking(
            $this->customer,
            $this->venue,
            '2026-12-19',
            [['court_id' => $this->court2->id, 'start_time' => '08:00', 'end_time' => '09:00']],
            null,
            null,
            'cash',
            'full'
        );
        $this->assertSame(180000.0, (float) $weekendBooking->final_amount);

        VenueHoliday::create([
            'venue_id' => $this->venue->id,
            'holiday_date' => '2026-12-20',
            'name' => 'Ngày lễ kiểm thử',
        ]);
        $holidayBooking = $service->createBooking(
            $this->customer,
            $this->venue,
            '2026-12-20',
            [['court_id' => $this->court1->id, 'start_time' => '08:00', 'end_time' => '09:00']],
            null,
            null,
            'cash',
            'full'
        );
        $this->assertSame(300000.0, (float) $holidayBooking->final_amount);
    }
}
