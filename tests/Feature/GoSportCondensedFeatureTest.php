<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtPricingRule;
use App\Models\OperatingHour;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\BookingActivity;
use App\Notifications\BookingConfirmation;
use App\Notifications\BookingReminder;
use App\Notifications\RegistrationCode;
use App\Services\BookingService;
use App\Services\CheckInService;
use App\Services\CourtAvailabilityService;
use Carbon\Carbon;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class GoSportCondensedFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $client1;

    protected User $client2;

    protected Venue $venue;

    protected Court $court1;

    protected Court $court2;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create Admin
        $this->admin = User::create([
            'name' => 'Admin GoSport',
            'email' => 'admin@gosport.vn',
            'phone' => '0901000001',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        // 2. Create Clients
        $this->client1 = User::create([
            'name' => 'Client One',
            'email' => 'client1@gosport.vn',
            'phone' => '0911000001',
            'password' => 'password123',
            'role' => 'client',
        ]);

        $this->client2 = User::create([
            'name' => 'Client Two',
            'email' => 'client2@gosport.vn',
            'phone' => '0911000002',
            'password' => 'password123',
            'role' => 'client',
        ]);

        // 3. Create Venue Complex
        $this->venue = Venue::create([
            'owner_id' => $this->admin->id,
            'name' => 'GoSport Arena Cầu Giấy',
            'slug' => 'gosport-arena-cau-giay',
            'address' => '26 Phạm Văn Đồng',
            'district' => 'Cầu Giấy',
            'city' => 'Hà Nội',
            'phone' => '02438886666',
            'opening_time' => '06:00:00',
            'closing_time' => '23:00:00',
            'is_active' => true,
        ]);

        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'QTV sân']);
        $this->admin->roles()->attach($role->id, ['venue_id' => $this->venue->id]);

        // 4. Operating hours
        for ($d = 0; $d <= 6; $d++) {
            OperatingHour::create([
                'venue_id' => $this->venue->id,
                'day_of_week' => $d,
                'open_time' => '06:00:00',
                'close_time' => '23:00:00',
                'is_closed' => false,
            ]);
        }

        // 5. Pricing Rules
        CourtPricingRule::create([
            'venue_id' => $this->venue->id,
            'name' => 'Giờ thường ngày trong tuần',
            'day_type' => 'weekday',
            'start_time' => '06:00:00',
            'end_time' => '17:00:00',
            'price_per_hour' => 120000.00,
            'is_peak' => false,
        ]);

        CourtPricingRule::create([
            'venue_id' => $this->venue->id,
            'name' => 'Giờ vàng tối trong tuần',
            'day_type' => 'weekday',
            'start_time' => '17:00:00',
            'end_time' => '22:00:00',
            'price_per_hour' => 200000.00,
            'is_peak' => true,
        ]);

        CourtPricingRule::create([
            'venue_id' => $this->venue->id,
            'name' => 'Khung giờ cuối tuần',
            'day_type' => 'weekend',
            'start_time' => '06:00:00',
            'end_time' => '23:00:00',
            'price_per_hour' => 190000.00,
            'is_peak' => true,
        ]);

        // 6. Courts
        $this->court1 = Court::create([
            'venue_id' => $this->venue->id,
            'court_number' => 1,
            'name' => 'Sân 1 - Yonex Standard',
            'surface_type' => 'Yonex BWF Standard',
            'is_active' => true,
        ]);

        $this->court2 = Court::create([
            'venue_id' => $this->venue->id,
            'court_number' => 2,
            'name' => 'Sân 2 - Victor Pro',
            'surface_type' => 'Victor Mat',
            'is_active' => true,
        ]);
    }

    public function test_overlap_and_revoked_assignment_prevent_price_changes(): void
    {
        $this->actingAs($this->admin);
        $rule = ['venue_id' => $this->venue->id, 'name' => 'Giá thử', 'day_type' => 'all', 'start_time' => '17:00', 'end_time' => '18:00', 'price_per_hour' => 50000];
        $this->post(route('admin.pricing.storeRule'), $rule)->assertSessionHasErrors('start_time');
        $this->admin->roles()->detach();
        $this->post(route('admin.pricing.storeRule'), $rule)->assertForbidden();
        $this->assertDatabaseMissing('court_pricing_rules', ['name' => 'Giá thử']);
    }

    public function test_qs04_pricing_rules_reject_overlap_and_new_rates_leave_existing_booking_unchanged(): void
    {
        $this->travelTo(Carbon::parse('2026-12-17 10:00:00'));
        $this->actingAs($this->admin)
            ->get(route('admin.pricing.index', ['venue_id' => $this->venue->id]))
            ->assertOk()
            ->assertSee('Ngày thường (T2 - T6)')
            ->assertSee('Cuối tuần (T7 &amp; CN)', false)
            ->assertSee('Ngày lễ');

        $this->actingAs($this->admin)->post(route('admin.pricing.storeRule'), [
            'venue_id' => $this->venue->id,
            'name' => 'Khung cuối ngày QS04',
            'day_type' => 'weekday',
            'start_time' => '22:00',
            'end_time' => '23:00',
            'price_per_hour' => 160000,
            'is_peak' => 0,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('court_pricing_rules', [
            'venue_id' => $this->venue->id,
            'name' => 'Khung cuối ngày QS04',
            'day_type' => 'weekday',
            'start_time' => '22:00:00',
            'end_time' => '23:00:00',
        ]);

        $this->actingAs($this->admin)->post(route('admin.pricing.storeRule'), [
            'venue_id' => $this->venue->id,
            'name' => 'Khung chồng lấn QS04',
            'day_type' => 'weekday',
            'start_time' => '16:00',
            'end_time' => '18:00',
            'price_per_hour' => 250000,
        ])->assertSessionHasErrors('start_time');
        $this->assertDatabaseMissing('court_pricing_rules', ['name' => 'Khung chồng lấn QS04']);

        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, '2026-12-18', [
            ['court_id' => $this->court1->id, 'start_time' => '16:00', 'end_time' => '17:00'],
        ]);
        $oldItem = $booking->items()->sole();
        $weekdayRule = $this->venue->pricingRules()->where('day_type', 'weekday')->where('start_time', '06:00:00')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.pricing.update'), [
            'rules' => [['id' => $weekdayRule->id, 'price_per_hour' => 135000]],
        ])->assertSessionHas('success');

        $newBooking = app(BookingService::class)->createBooking($this->client2, $this->venue, '2026-12-18', [
            ['court_id' => $this->court2->id, 'start_time' => '16:00', 'end_time' => '17:00'],
        ]);
        $this->assertSame(120000.0, (float) $oldItem->fresh()->hourly_rate);
        $this->assertSame(120000.0, (float) $oldItem->fresh()->amount);
        $this->assertSame(135000.0, (float) $newBooking->items()->sole()->hourly_rate);
        $this->assertSame(135000.0, (float) $newBooking->items()->sole()->amount);
    }

    public function test_reminder_is_sent_once_and_cancelled_bookings_are_excluded(): void
    {
        Notification::fake();
        $this->travelTo(now()->startOfDay()->addHours(8));
        $book = fn ($court) => app(BookingService::class)->createBooking($this->client1, $this->venue, today()->toDateString(), [
            ['court_id' => $court->id, 'start_time' => '09:00', 'end_time' => '10:00'],
        ]);
        $book($this->court1);
        $book($this->court2)->update(['status' => 'cancelled']);
        $this->artisan('bookings:remind-upcoming')->assertSuccessful();
        $this->artisan('bookings:remind-upcoming')->assertSuccessful();
        Notification::assertSentToTimes($this->client1, BookingReminder::class, 1);
        Notification::assertSentToTimes($this->client1, BookingConfirmation::class, 1);
    }

    public function test_customer_inbox_marks_only_own_messages_read(): void
    {
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, now()->addDay()->toDateString(), [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ]);
        $this->client1->notify(new BookingActivity($booking, 'test', 'Thông báo của tôi'));
        $this->client2->notify(new BookingActivity($booking, 'test', 'Thông báo khác'));
        $this->actingAs($this->client1)->get(route('inbox'))->assertOk()->assertSee('Thông báo của tôi')->assertDontSee('Thông báo khác');
        $this->post(route('inbox.read'))->assertRedirect();
        $this->assertSame(0, $this->client1->unreadNotifications()->count());
        $this->assertSame(1, $this->client2->unreadNotifications()->count());
    }

    public function test_expired_hold_releases_slot_and_late_payment_creates_only_one_refund(): void
    {
        config(['services.vnpay.hash_secret' => 'local-test-key']);
        $date = now()->addDay()->toDateString();
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, $date, [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ], paymentMethod: 'vnpay', paymentMode: 'full');
        $available = fn () => app(CourtAvailabilityService::class)->isSlotAvailable($this->court1->id, $date, '10:00', '11:00');
        $this->assertFalse($available());
        $this->travel(config('booking.payment_hold_minutes') + 1)->minutes();
        $this->artisan('bookings:expire-unpaid-holds')->assertSuccessful();
        $this->assertTrue($available());
        $payment = $booking->paymentTransactions()->sole();
        $params = ['vnp_Amount' => (int) $payment->amount * 100, 'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00', 'vnp_TxnRef' => $payment->transaction_code];
        $params['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($params), 'local-test-key');
        $this->getJson(route('vnpay.ipn', $params))->assertJsonPath('RspCode', '00');
        $this->getJson(route('vnpay.ipn', $params))->assertJsonPath('RspCode', '02');
        $this->assertDatabaseHas('refunds', ['booking_id' => $booking->id, 'amount' => $payment->amount]);
        $this->assertDatabaseCount('refunds', 1);
        $this->assertSame('expired', $booking->fresh()->status);
    }

    public function test_vnpay_return_settles_signed_payment_when_ipn_cannot_reach_local_app(): void
    {
        config(['services.vnpay.hash_secret' => 'local-test-key']);
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, now()->addDay()->toDateString(), [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ], paymentMethod: 'vnpay', paymentMode: 'full');
        $payment = $booking->paymentTransactions()->sole();
        $params = ['vnp_Amount' => (int) $payment->amount * 100, 'vnp_ResponseCode' => '00', 'vnp_TransactionNo' => '1001', 'vnp_TransactionStatus' => '00', 'vnp_TxnRef' => $payment->transaction_code];
        $params['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($params), 'local-test-key');
        $this->get(route('vnpay.return', $params))->assertRedirect()->assertSessionHas('success');
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame('paid', $booking->fresh()->payment_status);
        $this->getJson(route('vnpay.ipn', $params))->assertJsonPath('RspCode', '02');
        $this->getJson(route('vnpay.ipn', $params))->assertJsonPath('RspCode', '02');
        $this->assertEquals($booking->final_amount, $booking->fresh()->paidAmount());
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_vnpay_button_redirects_with_deposit_and_configured_return_url(): void
    {
        config([
            'services.vnpay.tmn_code' => 'TESTCODE',
            'services.vnpay.hash_secret' => 'local-test-key',
            'services.vnpay.url' => 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
            'services.vnpay.return_url' => 'https://gosport.example.test/payments/vnpay/return',
        ]);
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, today()->addDay()->toDateString(), [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ], paymentMethod: 'vnpay', paymentMode: 'deposit');
        $response = $this->actingAs($this->client1)->post(route('my-bookings.vnpay', $booking->booking_code))->assertRedirect();
        $url = $response->headers->get('Location');
        $this->assertSame('sandbox.vnpaytest.vn', parse_url($url, PHP_URL_HOST));
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $this->assertGreaterThan(0, (float) $booking->deposit_amount);
        $this->assertLessThan((float) $booking->final_amount, (float) $booking->deposit_amount);
        $this->assertSame((string) ((int) $booking->deposit_amount * 100), $params['vnp_Amount']);
        $this->assertSame(config('services.vnpay.return_url'), $params['vnp_ReturnUrl']);
        $this->assertSame('pending_payment', $booking->fresh()->status);
    }

    public function test_vnpay_cancelled_deposit_retries_at_same_amount_then_ipn_updates_booking(): void
    {
        config(['services.vnpay.tmn_code' => 'TESTCODE', 'services.vnpay.hash_secret' => 'local-test-key']);
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, today()->addDay()->toDateString(), [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ], paymentMethod: 'vnpay', paymentMode: 'deposit');
        $first = $booking->paymentTransactions()->sole();
        $ipn = function ($payment, string $code, ?int $amount = null) {
            $params = ['vnp_Amount' => $amount ?? (int) $payment->amount * 100, 'vnp_ResponseCode' => $code,
                'vnp_TransactionStatus' => $code, 'vnp_TxnRef' => $payment->transaction_code];
            $params['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($params), 'local-test-key');
            return $this->getJson(route('vnpay.ipn', $params));
        };
        $ipn($first, '24')->assertJsonPath('RspCode', '00');
        $this->assertSame('failed', $first->fresh()->status);
        $this->assertSame('pending_payment', $booking->fresh()->status);
        $this->actingAs($this->client1)->post(route('my-bookings.vnpay', $booking->booking_code))->assertRedirect();
        $retry = $booking->paymentTransactions()->where('status', 'pending')->sole();
        $this->assertNotSame($first->transaction_code, $retry->transaction_code);
        $this->assertEquals($booking->deposit_amount, $retry->amount);
        $ipn($retry, '00', (int) $retry->amount * 100 + 100)->assertJsonPath('RspCode', '04');
        $this->assertSame('pending_payment', $booking->fresh()->status);
        $ipn($retry, '00')->assertJsonPath('RspCode', '00');
        $ipn($retry, '00')->assertJsonPath('RspCode', '02');
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame('partially_paid', $booking->fresh()->payment_status);
        $this->assertEquals($booking->deposit_amount, $booking->fresh()->paidAmount());
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_revenue_export_contains_the_same_paid_total_as_report(): void
    {
        $date = now()->addDay()->toDateString();
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, $date, [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ]);
        $booking->update(['payment_status' => 'paid']);
        $query = ['from' => $date, 'to' => $date, 'venue_id' => $this->venue->id];
        $this->actingAs($this->admin)->get(route('admin.reports.index', $query))->assertOk()->assertSee(number_format($booking->final_amount, 0, ',', '.'));
        $response = $this->get(route('admin.reports.export', $query))->assertOk();
        $file = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        try {
            $this->assertTrue($zip->open($file));
            $sheet = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
            $this->assertEquals($booking->final_amount, (float) $sheet->sheetData->row[1]->c[2]->v);
            $this->assertSame(1, (int) $sheet->sheetData->row[1]->c[1]->v);
            $zip->close();
        } finally {
            unlink($file);
        }
    }

    public function test_desk_retries_do_not_duplicate_stock_or_payment_and_revoke_takes_effect(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 08:00'));
        $this->actingAs($this->admin);
        $booking = app(BookingService::class)->createWalkInBooking($this->admin, $this->venue, $this->court1, today()->toDateString(), '16:00', '16:30', 'Khách thử', '0900000011');
        $booking->update(['status' => 'checked_in']);
        $product = Product::create(['venue_id' => $this->venue->id, 'name' => 'Nước', 'sku' => 'TEST-WATER', 'selling_price' => 10000, 'stock_quantity' => 3, 'is_active' => true]);
        $service = ['product_id' => $product->id, 'quantity' => 2, 'request_id' => (string) Str::uuid()];
        $payment = ['method' => 'cash', 'amount' => 1000, 'request_id' => (string) Str::uuid()];
        for ($i = 0; $i < 2; $i++) {
            $this->post(route('staff.bookings.services', $booking), $service)->assertSessionHas('success');
            $this->post(route('staff.record-payment', $booking), $payment)->assertSessionHas('success');
        }
        $this->assertEquals(1, $product->fresh()->stock_quantity);
        $this->assertEquals($this->admin->id, $booking->paymentTransactions()->where('status', 'succeeded')->sole()->received_by_user_id);
        $this->assertEquals(79000, $booking->fresh()->outstandingAmount());
        $this->assertEquals($this->admin->id, $booking->services()->sole()->added_by_user_id);
        $this->admin->roles()->detach();
        $this->get(route('staff.bookings.bill', $booking))->assertForbidden();
        $this->post(route('staff.bookings.checkout', $booking), ['method' => 'cash', 'amount' => 79000])->assertForbidden();
    }

    public function test_completed_booking_has_one_review_and_hidden_rating_leaves_public_average(): void
    {
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, now()->addDay()->toDateString(), [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ]);
        $reviewUrl = route('my-bookings.review', $booking->booking_code);
        $data = ['rating' => 4, 'comment' => 'Sân sạch đẹp'];
        $booking->update(['status' => 'checked_in']);
        $this->actingAs($this->client1)->post($reviewUrl, $data)->assertSessionHas('error');
        $booking->update(['status' => 'completed']);
        $this->post($reviewUrl, $data)->assertSessionHas('success');
        $this->post($reviewUrl, ['rating' => 1, 'comment' => 'Nhận xét khác'])->assertSessionHas('error');
        $review = $booking->review()->sole();
        $this->assertEquals(4, $review->rating);
        $this->post(route('logout'));
        $this->actingAs($this->admin)->post(route('admin.reviews.approve', $review))->assertSessionHas('success');
        $this->post(route('admin.reviews.reply', $review), ['reply_text' => 'Cảm ơn khách hàng'])->assertSessionHas('success');
        $this->get(route('venues.show', $this->venue->slug))->assertSee('Sân sạch đẹp')->assertSee('Cảm ơn khách hàng');
        $this->post(route('admin.reviews.hide', $review))->assertForbidden();
        $this->post(route('logout'));
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->post(route('admin.reviews.hide', $review))->assertSessionHas('success');
        $this->get(route('venues.show', $this->venue->slug))->assertDontSee('Sân sạch đẹp');
        $this->assertEquals(0, $this->venue->fresh()->rating_avg);
        $this->assertEquals(0, $this->venue->fresh()->reviews_count);
    }

    public function test_public_venue_and_slot_api_hide_inactive_facilities(): void
    {
        $this->court2->update(['is_active' => false]);
        $page = route('venues.show', $this->venue->slug);
        $this->get($page)->assertOk()->assertSee($this->court1->name)->assertDontSee($this->court2->name);
        $this->getJson(route('api.courts.slots', $this->court2))->assertNotFound();
        $this->getJson(route('api.courts.slots', [$this->court1, 'date' => 'invalid']))->assertUnprocessable();
        $this->venue->update(['is_active' => false]);
        $this->get($page)->assertNotFound();
        $this->getJson(route('api.courts.slots', $this->court1))->assertNotFound();
    }

    public function test_qs23_quick_desk_search_rounds_start_and_lists_only_available_courts(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 07:43:00'));
        app(BookingService::class)->createBooking($this->client1, $this->venue, '2030-01-07', [
            ['court_id' => $this->court2->id, 'start_time' => '08:00', 'end_time' => '09:00'],
        ]);
        $this->actingAs($this->admin)
            ->getJson(route('staff.available-now', ['venue_id' => $this->venue->id]))
            ->assertOk()->assertJsonPath('start', '08:00')->assertJsonPath('end', '08:30')
            ->assertJsonCount(1, 'courts')->assertJsonPath('courts.0.id', $this->court1->id);
        $this->post(route('staff.bookings.walk-in'), [
            'venue_id' => $this->venue->id, 'court_id' => $this->court1->id,
            'booking_date' => '2030-01-07', 'start_time' => '08:00', 'end_time' => '08:30',
            'customer_name' => 'Khách đến ngay QS23', 'customer_phone' => '0900000023',
        ])->assertSessionHas('success');
        $quickBooking = Booking::where('customer_phone', '0900000023')->sole();
        $this->assertSame('08:00:00', $quickBooking->items()->sole()->start_time);
        $this->assertSame('08:30:00', $quickBooking->items()->sole()->end_time);
    }

    public function test_walk_in_booking_can_be_created_during_an_active_slot_but_not_after_it_ends(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 19:03:00'));

        $this->actingAs($this->admin)->post(route('staff.bookings.walk-in'), [
            'venue_id' => $this->venue->id,
            'court_id' => $this->court1->id,
            'booking_date' => '2030-01-07',
            'start_time' => '19:00',
            'end_time' => '20:00',
            'customer_name' => 'Khách đang chơi',
            'customer_phone' => '0900000190',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', ['customer_phone' => '0900000190']);
        $this->assertTrue(app(CourtAvailabilityService::class)->isSlotAvailable(
            $this->court2->id, '2030-01-07', '19:00', '20:00', null, true
        ));

        try {
            app(BookingService::class)->createWalkInBooking(
                $this->admin, $this->venue, $this->court2, '2030-01-07', '18:00', '19:00', 'Khách muộn', '0900000191'
            );
            $this->fail('A completed time slot must not be bookable at the desk.');
        } catch (Exception $exception) {
            $this->assertSame('Không thể chọn khung giờ đã qua.', $exception->getMessage());
        }
    }

    public function test_qs06_day_and_week_schedule_identifies_online_and_walk_in_bookings(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 08:00:00'));
        $service = app(BookingService::class);
        $desk = $service->createWalkInBooking($this->admin, $this->venue, $this->court1, '2030-01-07', '10:00', '10:30', 'Khách tại quầy QS06', '0900000061');
        $online = $service->createBooking($this->client1, $this->venue, '2030-01-08', [
            ['court_id' => $this->court2->id, 'start_time' => '11:00', 'end_time' => '12:00'],
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.schedule.index', ['venue_id' => $this->venue->id, 'date' => '2030-01-07', 'period' => 'day']))
            ->assertOk()->assertSee($desk->booking_code)->assertSee('Tại quầy')->assertDontSee($online->booking_code);
        $this->get(route('admin.schedule.index', ['venue_id' => $this->venue->id, 'date' => '2030-01-07', 'period' => 'week']))
            ->assertOk()->assertSee($desk->booking_code)->assertSee($online->booking_code)->assertSee('Tại quầy')->assertSee('Online');
    }

    public function test_qs07_online_and_walk_in_orders_share_collision_validation(): void
    {
        $date = today()->addDays(2)->toDateString();
        $service = app(BookingService::class);
        $online = $service->createBooking($this->client1, $this->venue, $date, [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ]);

        $this->actingAs($this->admin)->post(route('staff.bookings.walk-in'), [
            'venue_id' => $this->venue->id, 'court_id' => $this->court1->id, 'booking_date' => $date,
            'start_time' => '10:00', 'end_time' => '11:00', 'customer_name' => 'Khách trùng', 'customer_phone' => '0900000071',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseHas('bookings', ['id' => $online->id, 'status' => 'confirmed']);

        $desk = $service->createWalkInBooking($this->admin, $this->venue, $this->court2, $date, '10:00', '11:00', 'Khách tại quầy QS07', '0900000072');
        $this->actingAs($this->admin)->post(route('booking.submit'), [
            'venue_id' => $this->venue->id, 'booking_date' => $date,
            'slots' => [['court_id' => $this->court2->id, 'start_time' => '10:00', 'end_time' => '11:00']],
            'payment_method' => 'cash', 'payment_mode' => 'full',
        ])->assertRedirect(route('venues.show', ['slug' => $this->venue->slug, 'date' => $date, 'slot_conflict' => 1,
            'conflict_court' => $this->court2->id, 'conflict_start' => '10:00']));
        $this->assertDatabaseCount('bookings', 2);
        $this->assertSame($desk->id, Booking::where('created_by_staff_id', $this->admin->id)->sole()->id);
    }

    public function test_qs26_staff_can_extend_a_checked_in_booking_on_the_same_court(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 07:00:00'));
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, '2030-01-07', [
            ['court_id' => $this->court1->id, 'start_time' => '08:00', 'end_time' => '09:00'],
        ]);
        $booking->update(['status' => 'checked_in']);
        $this->travelTo(Carbon::parse('2030-01-07 08:30:00'));
        $sourceItem = $booking->items()->sole();

        $this->actingAs($this->admin)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Gia hạn sân đang sử dụng')
            ->assertSee($booking->booking_code)
            ->assertSee('Gia hạn')
            ->assertSee('extend_item='.$sourceItem->id, false);

        $this->post(route('staff.bookings.extend'), [
            'booking_item_id' => $sourceItem->id,
            'additional_minutes' => 30,
        ])->assertSessionHas('success');

        $extension = Booking::where('parent_booking_id', $booking->id)->sole();
        $this->assertSame($this->court1->id, (int) $extension->items()->sole()->court_id);
        $this->assertSame('09:00:00', $extension->items()->sole()->start_time);
        $this->assertSame('09:30:00', $extension->items()->sole()->end_time);
    }

    public function test_qs26_staff_gets_conflict_when_the_next_slot_is_booked(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 07:00:00'));
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, '2030-01-07', [
            ['court_id' => $this->court1->id, 'start_time' => '08:00', 'end_time' => '09:00'],
        ]);
        $booking->update(['status' => 'checked_in']);
        app(BookingService::class)->createBooking($this->client2, $this->venue, '2030-01-07', [
            ['court_id' => $this->court1->id, 'start_time' => '09:00', 'end_time' => '10:00'],
        ]);
        $this->travelTo(Carbon::parse('2030-01-07 08:30:00'));
        $sourceItem = $booking->items()->sole();

        $this->actingAs($this->admin)->post(route('staff.bookings.extend'), [
            'booking_item_id' => $sourceItem->id,
            'additional_minutes' => 30,
        ])->assertSessionHas('error', fn ($error) => str_contains($error, 'vừa có người đặt'));

        $this->assertSame(2, Booking::count());
        $this->assertDatabaseMissing('bookings', ['parent_booking_id' => $booking->id]);
    }

    public function test_staff_desk_shows_payment_button_only_for_unpaid_active_orders(): void
    {
        $booking = app(BookingService::class)->createWalkInBooking(
            $this->admin,
            $this->venue,
            $this->court1,
            today()->addDays(2)->toDateString(),
            '10:00',
            '11:00',
            'Khách kiểm tra nút thu tiền',
            '0900000073'
        );

        $this->actingAs($this->admin)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Thu tiền ngay')
            ->assertSee(route('staff.bookings.bill', $booking));

        app(BookingService::class)->recordPayment($booking, $this->admin, (float) $booking->final_amount, 'cash');

        $this->actingAs($this->admin)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertDontSee('Thu tiền ngay');
    }

    public function test_staff_booking_list_shows_creation_time_newest_first(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 08:00:00'));
        $service = app(BookingService::class);
        $older = $service->createWalkInBooking($this->admin, $this->venue, $this->court1,
            '2030-01-07', '10:00', '11:00', 'Khách cũ', '0900000074');
        $this->travelTo(Carbon::parse('2030-01-07 08:01:00'));
        $newer = $service->createWalkInBooking($this->admin, $this->venue, $this->court1,
            '2030-01-07', '11:00', '12:00', 'Khách mới', '0900000075');

        $this->actingAs($this->admin)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([$newer->booking_code, $older->booking_code])
            ->assertSee($newer->created_at->format('d/m/Y H:i'));
    }

    public function test_nf04_operating_day_keeps_late_slot_in_local_timezone(): void
    {
        $start = \App\Support\CourtTime::at('2030-01-07', '23:00');
        $end = \App\Support\CourtTime::at('2030-01-07', '24:00');
        $this->assertSame('2030-01-07 23:00 +07:00', $start->format('Y-m-d H:i P'));
        $this->assertSame('2030-01-08 00:00 +07:00', $end->format('Y-m-d H:i P'));
    }

    public function test_qt02_venue_requires_approval_before_public_listing_and_slots(): void
    {
        $this->venue->update(['approval_status' => 'pending']);
        $listing = route('home');
        $detail = route('venues.show', $this->venue->slug);
        $slots = route('api.courts.slots', [$this->court1, 'date' => today()->addDay()->toDateString()]);
        $this->get($listing)->assertOk()->assertDontSee($this->venue->name);
        $this->get($detail)->assertNotFound();
        $this->getJson($slots)->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post(route('admin.venues.approve', $this->venue))->assertRedirect();
        $this->assertSame('approved', $this->venue->fresh()->approval_status);
        $this->get($listing)->assertOk()->assertSee($this->venue->name);
        $this->getJson($slots)->assertOk();
    }

    public function test_qt04_locked_account_cannot_log_in_or_book(): void
    {
        $this->client1->update(['is_active' => false]);
        $this->from(route('login'))->post(route('login'), [
            'email' => $this->client1->email,
            'password' => 'password123',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->client1)->post(route('booking.submit'))
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_kh13_qs15_qt11_voucher_scope_expiration_and_usage_limit(): void
    {
        $voucher = \App\Models\Voucher::create([
            'venue_id' => $this->venue->id, 'code' => 'CHECKLIST', 'title' => 'Checklist',
            'discount_value' => 10000, 'usage_limit' => 1,
            'start_date' => today()->subDays(2), 'end_date' => today()->addDay(),
        ]);
        $service = app(\App\Services\VoucherService::class);
        $otherVenue = $this->venue->replicate()->fill(['slug' => 'other-venue']);
        $otherVenue->save();
        $apply = fn (Venue $venue) => $service->applyVoucher('CHECKLIST', 150000, $this->client1->id, $venue->id);
        $this->assertSame(10000.0, $apply($this->venue)['discount']);
        $this->assertStringContainsString('chỉ áp dụng tại cụm sân', $apply($otherVenue)['message']);
        $voucher->update(['venue_id' => null]);
        $this->assertSame(10000.0, $apply($otherVenue)['discount']);
        $voucher->update(['used_count' => 1]);
        $this->assertStringContainsString('hết lượt', $apply($otherVenue)['message']);
        $voucher->update(['used_count' => 0, 'end_date' => today()->subDay()]);
        $this->assertStringContainsString('hết hạn', $apply($otherVenue)['message']);
    }

    public function test_qt10_email_and_sms_template_replace_booking_variables(): void
    {
        $message = \App\Models\NotificationTemplate::render('booking_confirmation', [
            'customer' => 'Khách kiểm thử', 'venue' => 'Sân kiểm thử',
            'booking_code' => 'GS123', 'start_time' => '19:00',
        ]);
        $this->assertSame('Xin chào Khách kiểm thử', $message['greeting']);
        $this->assertSame('Xác nhận đặt sân tại Sân kiểm thử', $message['subject']);
        $this->assertStringContainsString('GS123 bắt đầu lúc 19:00 tại Sân kiểm thử', $message['body']);
        $this->assertStringContainsString('GS123 tai Sân kiểm thử, bat dau 19:00', $message['sms_body']);
    }

    public function test_system_content_is_scoped_and_respects_publication_time(): void
    {
        $this->actingAs($this->admin)->get(route('admin.content.index'))->assertForbidden();
        $this->post(route('logout'));
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        foreach (['news', 'about', 'faq', 'banner'] as $kind) {
            $data = ['title' => 'Nội dung '.$kind, 'content' => 'Thông tin chi tiết', 'kind' => $kind,
                'is_published' => 1, 'thumbnail' => 'https://example.org/banner.png'];
            $this->post(route('admin.content.store'), $data)->assertSessionHasNoErrors()->assertRedirect(route('admin.content.index'));
            $post = \App\Models\Post::where('kind', $kind)->sole();
            $url = route('hub.show', $post->slug);
            $this->get($url)->assertOk()->assertSee($data['title']);
            $this->put(route('admin.content.update', $post), $data + ['published_at' => now()->addDay()->toDateTimeString()])->assertSessionHasNoErrors();
            $this->get($url)->assertNotFound();
            $this->get(route('hub'))->assertDontSee($data['title']);
            $this->get(route('home'))->assertDontSee($data['title']);
        }
    }

    public function test_weekly_schedule_and_overdue_alert_survive_automatic_completion(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 08:00'));
        $service = app(BookingService::class);
        $desk = $service->createWalkInBooking($this->admin, $this->venue, $this->court1, '2030-01-07', '10:00', '10:30', 'Khách tại quầy', '0900000023');
        $online = $service->createBooking($this->client1, $this->venue, '2030-01-08', [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ]);
        $desk->update(['status' => 'checked_in']);
        $this->travelTo(Carbon::parse('2030-01-07 10:25'));
        $this->actingAs($this->admin)->get(route('admin.bookings.index', ['q' => '0900000023']))->assertSee($desk->booking_code)->assertDontSee($online->booking_code);
        $url = route('admin.schedule.index', ['date' => '2030-01-07', 'period' => 'week']);
        $this->get($url)->assertOk()->assertSee('Khách tại quầy')->assertSee($this->client1->name)
            ->assertSee('Tại quầy')->assertSee('Online')
            ->assertViewHas('alerts', fn ($alerts) => $alerts->sole()->state === 'ending_soon');
        $this->travel(12)->minutes();
        $this->artisan('bookings:complete-expired')->assertSuccessful();
        $this->get($url)->assertViewHas('alerts', fn ($alerts) => $alerts->sole()->state === 'overdue');
    }

    public function test_explore_filters_price_and_amenity_and_offers_real_alternatives(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 08:00'));
        $this->venue->update(['latitude' => 21, 'longitude' => 105]);
        $other = $this->venue->replicate();
        $other->fill(['name' => 'Sân lân cận', 'slug' => 'san-lan-can', 'latitude' => 21.01])->save();
        $court = $this->court1->replicate();
        $court->venue_id = $other->id;
        $court->save();
        $water = \App\Models\Amenity::create(['name' => 'Bãi xe', 'icon' => 'local_parking']);
        $this->venue->amenities()->attach($water);
        $other->amenities()->attach($water);
        $filters = ['q' => $this->venue->name, 'date' => '2030-01-07', 'start_time' => '10:00', 'end_time' => '11:00',
            'amenities' => [$water->id], 'max_price' => 160000];
        $this->get(route('explore', $filters))->assertOk()->assertViewHas('venues', fn ($v) => $v->count() === 1
            && $v->sole()->courts->count() === 2);
        app(BookingService::class)->createBooking($this->client1, $this->venue, $filters['date'], [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ]);
        $this->get(route('explore', $filters))->assertOk()->assertViewHas('venues', fn ($v) => $v->count() === 1
            && $v->sole()->courts->count() === 1 && $v->sole()->courts->sole()->id === $this->court2->id);
        app(BookingService::class)->createBooking($this->client1, $this->venue, $filters['date'], [
            ['court_id' => $this->court2->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ]);
        $this->get(route('explore', $filters))->assertOk()->assertViewHas('venues', fn ($v) => $v->isEmpty())
            ->assertSee('Khung giờ gần nhất cùng ngày')->assertSee('Sân lân cận')->assertSee('Cụm sân gần nhất còn trống đúng giờ');
        $this->get(route('explore', ['q' => '%']))->assertSee('Không tìm thấy cụm sân phù hợp');
    }

    public function test_kh02_filters_indoor_outdoor_and_light_parking_amenities_on_available_courts(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 08:00:00'));
        $this->court1->update(['environment' => 'indoor']);
        $this->court2->update(['environment' => 'outdoor']);
        $lights = \App\Models\Amenity::create(['name' => 'Đèn chiếu sáng', 'icon' => 'light']);
        $parking = \App\Models\Amenity::create(['name' => 'Bãi xe', 'icon' => 'local_parking']);
        $this->venue->amenities()->attach([$lights->id, $parking->id]);

        $filters = [
            'date' => '2030-01-08', 'start_time' => '10:00', 'end_time' => '11:00',
            'amenities' => [$lights->id, $parking->id],
        ];
        $this->get(route('explore', $filters + ['environment' => 'indoor']))
            ->assertOk()->assertSee('Không gian sân')->assertViewHas('venues', fn ($venues) => $venues->count() === 1
                && $venues->sole()->courts->pluck('id')->all() === [$this->court1->id]);
        $this->get(route('explore', $filters + ['environment' => 'outdoor']))
            ->assertOk()->assertViewHas('venues', fn ($venues) => $venues->count() === 1
                && $venues->sole()->courts->pluck('id')->all() === [$this->court2->id]);
    }

    public function test_kh02_returns_nearest_valid_window_for_non_slot_duration_search(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 08:00:00'));
        $response = $this->get(route('explore', [
            'q' => $this->venue->name,
            'date' => '2030-01-08',
            'start_time' => '09:30',
            'end_time' => '11:25',
        ]));
        $response->assertOk()
            ->assertViewHas('venues', fn ($venues) => $venues->isEmpty())
            ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->isNotEmpty()
                && $suggestions->first()['from'] === '09:00'
                && $suggestions->first()['to'] === '11:00')
            ->assertSee('Khung giờ gần nhất cùng ngày')
            ->assertSee('09:00–11:00');
        $offer = $response->viewData('suggestions')->first();
        $this->get(route('venues.show', [
            'slug' => $offer['venue']->slug,
            'date' => '2030-01-08',
            'suggest_court' => $offer['court_id'],
            'suggest_start' => $offer['suggest_start'],
            'suggest_end' => $offer['suggest_end'],
        ]))->assertOk()->assertViewHas('initialSelection', fn ($selection) => count($selection) === 2
            && $selection[0]['start_time'] === '09:00:00'
            && $selection[1]['end_time'] === '11:00:00');
    }

    public function test_check_in_requires_scoped_paid_confirmed_booking_on_play_date(): void
    {
        $tomorrow = now()->addDay()->startOfDay();
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, $tomorrow->toDateString(), [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ]);
        $booking->update(['payment_status' => 'paid']);
        $service = app(CheckInService::class);
        $check = fn (array $venues) => $service->verifyAndCheckIn($booking->booking_code, $this->admin->id, 'staff_manual', $venues)['success'];
        $this->assertFalse($check([$this->venue->id]));
        $this->travelTo($tomorrow);
        $this->assertFalse($check([]));
        $booking->update(['status' => 'cancelled']);
        $this->assertFalse($check([$this->venue->id]));
        $this->assertDatabaseCount('check_ins', 0);
        $booking->update(['status' => 'confirmed']);
        $this->assertTrue($check([$this->venue->id]));
        $this->assertFalse($check([$this->venue->id]));
        $this->assertDatabaseCount('check_ins', 1);
        $this->assertSame('checked_in', $booking->fresh()->status);
    }

    private function checklistBooking(?string $date = null): Booking
    {
        return app(BookingService::class)->createBooking($this->client1, $this->venue, $date ?? today()->addDays(3)->toDateString(), [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ]);
    }

    public function test_kh18_qs13_early_and_late_cancellation_release_slots_and_log_refund(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 10:00:00'));
        $this->venue->update(['cancellation_cutoff_hours' => 12, 'cancellation_refund_percentage' => 50]);
        $service = app(BookingService::class);
        foreach (['2030-01-07' => false, '2030-01-08' => true, '2030-01-09' => true] as $date => $refundable) {
            $booking = $refundable ? $this->checklistBooking($date) : $service->createBooking($this->client1, $this->venue, $date, [
                ['court_id' => $this->court1->id, 'start_time' => '11:00', 'end_time' => '12:00'],
            ]);
            $service->recordPayment($booking, $this->admin, 30000, 'cash');
            $this->actingAs($this->client1)->post(route('my-bookings.cancel', $booking), ['reason' => 'Thay đổi kế hoạch'])
                ->assertSessionHas('success');
            $this->assertSame('cancelled', $booking->fresh()->status);
            $item = $booking->items()->sole();
            $this->assertTrue(app(CourtAvailabilityService::class)->isSlotAvailable($this->court1->id, $date, $item->start_time, $item->end_time));
            $refunds = \App\Models\Refund::where('booking_id', $booking->id);
            $this->assertSame($refundable ? 1 : 0, $refunds->count());
            if ($refundable) {
                $this->assertEquals(15000, $refunds->value('amount'));
                $this->assertSame('processed', $refunds->value('status'));
                $this->post(route('my-bookings.cancel', $booking), ['reason' => 'Gửi lại'])->assertSessionHas('error');
                $this->assertSame(1, $refunds->count());
            }
        }
    }

    public function test_customer_cannot_cancel_at_or_after_start(): void
    {
        $date = today()->addDay()->toDateString();
        $booking = $this->checklistBooking($date);
        app(BookingService::class)->recordPayment($booking, $this->admin, 30000, 'cash');
        $this->travelTo(Carbon::parse($date.' 10:00:00'));
        $this->actingAs($this->client1);
        foreach ([0, 1] as $minutes) {
            $this->travel($minutes)->minutes();
            $this->post(route('my-bookings.cancel', $booking), ['reason' => 'Hủy sau giờ bắt đầu'])->assertSessionHas('error');
            $this->assertSame('confirmed', $booking->fresh()->status);
            $this->assertDatabaseCount('refunds', 0);
        }
    }

    public function test_kh16_qt14_invoice_matches_payment_and_dashboard_total(): void
    {
        $booking = $this->checklistBooking();
        $total = (float) $booking->final_amount;
        app(BookingService::class)->recordPayment($booking, $this->admin, $total, 'cash');
        $this->actingAs($this->client1)->get(route('my-bookings.invoice', $booking))
            ->assertOk()->assertSee($this->court1->name)->assertSee('10:00')
            ->assertViewHas('paidAmount', $total);
        $this->post(route('logout'));
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get(route('admin.dashboard'))->assertOk()->assertViewHas('totalRevenue', $total)
            ->assertViewHas('venues', fn ($venues) => (float) $venues->sum('paid_revenue') === $total);
    }

    public function test_kh11_preview_identifies_conflict_without_creating_contract(): void
    {
        $booking = $this->checklistBooking();
        $date = $booking->booking_date;
        $this->actingAs($this->client2)->post(route('recurring-bookings.preview'), [
            'venue_id' => $this->venue->id, 'court_id' => $this->court1->id,
            'frequency' => 'weekly', 'day_of_week' => $date->dayOfWeek,
            'start_date' => $date->toDateString(), 'end_date' => $date->copy()->addWeek()->toDateString(),
            'start_time' => '10:00', 'end_time' => '11:00',
        ])->assertOk()->assertViewHas('conflicts', fn ($conflicts) => count($conflicts) === 1);
        $this->assertDatabaseCount('recurring_contracts', 0);
    }

    public function test_qs17_crm_finds_customer_by_phone_within_scope(): void
    {
        $this->checklistBooking();
        $this->actingAs($this->admin)->get(route('admin.crm.index', ['search' => $this->client1->phone]))
            ->assertOk()->assertSee($this->client1->phone)->assertDontSee($this->client2->phone);
        $this->get(route('admin.crm.index', ['search' => $this->client2->phone]))
            ->assertOk()->assertViewHas('users', fn ($users) => $users->total() === 0);
    }

    public function test_qt16_crm_booking_count_is_limited_to_managed_venues(): void
    {
        $this->checklistBooking();
        $otherVenue = $this->venue->replicate();
        $otherVenue->slug = 'crm-other-venue';
        $otherVenue->save();

        foreach ([1, 2] as $number) {
            Booking::create([
                'booking_code' => "GS-CRM-FOREIGN-{$number}",
                'user_id' => $this->client1->id,
                'venue_id' => $otherVenue->id,
                'booking_date' => today()->addDays($number),
                'total_amount' => 100000,
                'final_amount' => 100000,
                'check_in_token' => Str::random(64),
            ]);
        }

        $this->assertSame([(int) $this->venue->id], $this->admin->managedVenueIds());

        $managerResponse = $this->actingAs($this->admin)
            ->get(route('admin.crm.index', ['search' => $this->client1->phone]))
            ->assertOk();
        $this->assertSame(1, (int) $managerResponse->viewData('users')->first()->bookings_count);

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->post(route('logout'));
        $superAdminResponse = $this->actingAs($superAdmin)
            ->get(route('admin.crm.index', ['search' => $this->client1->phone]))
            ->assertOk();
        $this->assertSame(3, (int) $superAdminResponse->viewData('users')->first()->bookings_count);
    }

    public function test_qt16_changing_ids_cannot_access_another_venues_admin_records(): void
    {
        $otherVenue = $this->venue->replicate();
        $otherVenue->slug = 'id-swap-other-venue';
        $otherVenue->save();
        $foreignBooking = Booking::create([
            'booking_code' => 'GS-ID-SWAP-FOREIGN',
            'user_id' => $this->client2->id,
            'venue_id' => $otherVenue->id,
            'booking_date' => today()->addDay(),
            'total_amount' => 100000,
            'final_amount' => 100000,
            'check_in_token' => Str::random(64),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.venues.edit', $otherVenue->id))
            ->assertNotFound();
        $this->get(route('admin.bookings.show', $foreignBooking->id))->assertForbidden();
        $this->post(route('admin.bookings.cancel', $foreignBooking->id), ['reason' => 'ID đổi thử'])
            ->assertForbidden();
        $this->post(route('admin.pricing.storeRule'), [
            'venue_id' => $otherVenue->id,
            'name' => 'Không được phép tạo',
            'day_type' => 'all',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'price_per_hour' => 100000,
        ])->assertForbidden();
        $this->assertDatabaseMissing('court_pricing_rules', [
            'venue_id' => $otherVenue->id,
            'name' => 'Không được phép tạo',
        ]);
    }

    public function test_qt13_used_amenity_cannot_be_deleted(): void
    {
        $amenity = \App\Models\Amenity::create(['name' => 'Tiện ích kiểm thử', 'icon' => 'wifi']);
        $this->venue->amenities()->attach($amenity);
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->delete(route('admin.catalog.amenities.destroy', $amenity))->assertSessionHasErrors('catalog');
        $this->assertDatabaseHas('amenities', ['id' => $amenity->id]);
    }

    public function test_qt06_system_booking_filters_apply_together(): void
    {
        $booking = $this->checklistBooking();
        $other = $this->checklistBooking(today()->addDays(4)->toDateString());
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $filters = ['venue_id' => $this->venue->id, 'date' => $booking->booking_date->toDateString(),
            'status' => $booking->status, 'q' => $this->client1->phone];
        $matches = fn ($orders) => $orders->getCollection()->modelKeys() === [$booking->id];
        $this->get(route('admin.bookings.index', $filters))->assertOk()
            ->assertViewHas('bookings', $matches)->assertDontSee($other->booking_code);
        $this->get(route('admin.bookings.index', array_replace($filters, ['q' => $this->client2->phone])))
            ->assertOk()->assertViewHas('bookings', fn ($orders) => $orders->total() === 0);
    }

    public function test_c05_password_change_requires_old_password_and_rejects_stale_session(): void
    {
        $oldHash = $this->client1->password;
        $this->actingAs($this->client1);
        $data = ['password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!'];
        $this->put(route('profile.password.update'), $data + ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame($oldHash, $this->client1->fresh()->password);
        $this->put(route('profile.password.update'), $data + ['current_password' => 'password123'])
            ->assertSessionHas('success');
        $this->get(route('wallet.show'))->assertOk();
        $this->withSession(['password_hash_web' => $oldHash])
            ->get(route('wallet.show'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_qt16_reconciliation_counts_online_gateways_and_only_their_refunds(): void
    {
        $booking = $this->checklistBooking();
        $service = app(BookingService::class);
        $payment = $service->recordPayment($booking, $this->admin, 10000, 'cash');
        foreach (['momo' => 30000, 'zalopay' => 50000, 'vnpay' => 20000] as $gateway => $amount) {
            $transaction = $payment->replicate();
            $transaction->forceFill(['transaction_code' => 'QT16-'.$gateway, 'gateway' => $gateway, 'amount' => $amount])->save();
            if ($gateway === 'momo') {
                $onlinePayment = $transaction;
            }
        }
        foreach ([$payment, $onlinePayment] as $transaction) {
            \App\Models\Refund::create([
                'booking_id' => $booking->id, 'payment_transaction_id' => $transaction->id,
                'amount' => 5000, 'reason' => 'Kiểm tra đối soát', 'status' => 'processed',
            ]);
        }
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get(route('admin.reconciliation.index'))->assertOk()
            ->assertViewHas('totals', fn ($totals) => $totals['payment_count'] === 3
                && $totals['momo'] === 30000.0 && $totals['zalopay'] === 50000.0
                && $totals['refunded'] === 5000.0 && $totals['net'] === 95000.0);
    }

    public function test_kh06_kh12_kh15_qs22_online_booking_updates_slot_service_debt_and_admin_inbox(): void
    {
        $date = today()->addDays(3)->toDateString();
        $product = Product::create(['venue_id' => $this->venue->id, 'name' => 'Nước kiểm thử', 'sku' => 'KH12', 'selling_price' => 10000, 'stock_quantity' => 3, 'is_active' => true]);
        $slotUrl = route('api.courts.slots', [$this->court1, 'date' => $date]);
        $slot = fn () => collect($this->getJson($slotUrl)->assertOk()->json('slots'))->firstWhere('start_time', '10:00:00');
        $this->assertTrue($slot()['is_available']);
        $this->actingAs($this->client1)->post(route('booking.submit'), [
            'venue_id' => $this->venue->id, 'booking_date' => $date,
            'slots' => [['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00']],
            'services' => [$product->id => 2], 'payment_method' => 'vnpay', 'payment_mode' => 'deposit',
        ])->assertSessionHas('success');
        $booking = Booking::firstOrFail();
        $this->assertEquals(20000, $booking->services()->sum('total_price'));
        $this->assertEquals((float) $booking->items()->sum('amount') + 20000, $booking->final_amount);
        $this->assertFalse($slot()['is_available']);
        $this->assertSame(1, $this->admin->fresh()->unreadNotifications()->count());

        $amount = (float) $booking->deposit_amount;
        $this->assertGreaterThan(0, $amount);
        app(BookingService::class)->recordPayment($booking, $this->admin, $amount, 'cash');
        $this->assertEquals((float) $booking->final_amount - $amount, $booking->fresh()->outstandingAmount());
        $this->get(route('my-bookings.show', $booking->booking_code))->assertOk()
            ->assertSee(number_format($amount, 0, ',', '.'))
            ->assertSee(number_format((float) $booking->final_amount - $amount, 0, ',', '.'));
    }

    public function test_kh17_qs08_qt18_admin_cancellation_notifies_customer_and_updates_history(): void
    {
        $booking = $this->checklistBooking();
        $this->actingAs($this->admin)->post(route('admin.bookings.cancel', $booking), ['reason' => 'Lịch bảo trì'])
            ->assertSessionHas('success');
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertTrue($this->client1->fresh()->notifications()->exists());
        $this->assertDatabaseHas('activity_logs', ['action' => 'booking.cancelled']);
        $this->post(route('logout'));
        $this->actingAs($this->client1)->get(route('my-bookings', ['tab' => 'cancelled']))->assertOk()->assertSee($booking->booking_code)->assertSee('Đã Hủy');
    }

    public function test_qs10_no_show_is_recorded_in_status_history(): void
    {
        $date = today()->addDay()->toDateString();
        $booking = $this->checklistBooking($date);
        $booking->update(['status' => 'confirmed']);
        $this->actingAs($this->admin)->post(route('admin.bookings.no-show', $booking))->assertSessionHas('error');
        $this->travelTo(Carbon::parse($date.' 10:01'));
        $this->withSession(['last_activity_at' => now()->timestamp])->post(route('admin.bookings.no-show', $booking))->assertSessionHas('success');
        $this->assertSame('no_show', $booking->fresh()->status);
        $this->assertTrue($booking->statusHistories()->where('new_status', 'no_show')
            ->where('changed_by_user_id', $this->admin->id)->exists());
    }

    public function test_qs18_manager_reply_is_displayed_with_public_review(): void
    {
        $booking = $this->checklistBooking();
        $review = \App\Models\Review::create(['venue_id' => $this->venue->id, 'booking_id' => $booking->id,
            'user_id' => $this->client1->id, 'rating' => 5, 'comment' => 'Sân sạch', 'is_approved' => true]);
        $this->actingAs($this->admin)->post(route('admin.reviews.reply', $review), ['reply_text' => 'Cảm ơn bạn đã đến sân'])
            ->assertSessionHas('success');
        $this->post(route('logout'));
        $this->get(route('venues.show', $this->venue->slug))->assertOk()->assertSeeInOrder(['Sân sạch', 'Cảm ơn bạn đã đến sân']);
    }

    public function test_qt09_global_cancellation_default_and_venue_override(): void
    {
        \App\Models\PlatformSetting::updateOrCreate(['key' => 'booking_cancel_cutoff_hours'], ['value' => '12']);
        \App\Models\PlatformSetting::updateOrCreate(['key' => 'booking_refund_percentage'], ['value' => '70']);
        $booking = $this->checklistBooking();
        $service = app(BookingService::class);
        $global = $service->cancellationPolicy($booking->fresh());
        $this->assertSame(12, $global['cutoff_hours']);
        $this->assertEquals(70, $global['refund_percentage']);
        $this->venue->update(['cancellation_cutoff_hours' => 6, 'cancellation_refund_percentage' => 40]);
        $local = $service->cancellationPolicy($booking->fresh());
        $this->assertSame(6, $local['cutoff_hours']);
        $this->assertEquals(40, $local['refund_percentage']);
        $this->get(route('terms'))->assertOk();
    }

    public function test_qs16_qt05_role_update_changes_permissions_for_two_staff_members(): void
    {
        $frontDesk = Role::firstOrCreate(['name' => 'receptionist'], [
            'display_name' => 'Lễ tân & Thu ngân',
            'permissions' => ['check_in', 'walk_in', 'payment'],
        ]);
        $staff = collect([1, 2])->map(function ($number) {
            $user = User::factory()->create(['role' => 'staff']);
            $user->staffProfile()->create(['venue_id' => $this->venue->id,
                'employee_code' => 'TEST-'.$number, 'position' => 'receptionist', 'hire_date' => today()]);
            return $user;
        });
        foreach ($staff as $user) {
            $this->assertTrue($user->hasStaffPermission('payment'));
            $this->assertTrue($user->hasStaffPermission('check_in'));
            $this->assertTrue($user->hasStaffPermission('walk_in'));
        }
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->put(route('admin.role-permissions.update', $frontDesk), ['permissions' => ['check_in']])
            ->assertSessionHas('success');
        foreach ($staff as $user) {
            $this->assertFalse($user->hasStaffPermission('payment'));
            $this->assertFalse($user->hasStaffPermission('walk_in'));
            $this->assertTrue($user->hasStaffPermission('check_in'));
        }
    }

    public function test_staff_position_picker_merges_reception_and_cashier_permissions(): void
    {
        $user = User::factory()->create(['role' => 'staff']);
        $profile = $user->staffProfile()->create([
            'venue_id' => $this->venue->id,
            'employee_code' => 'TEST-MERGED',
            'position' => 'cashier',
            'hire_date' => today(),
        ]);

        $this->assertSame('receptionist', $profile->normalizedPosition());
        $this->assertTrue($user->hasStaffPermission('check_in'));
        $this->assertTrue($user->hasStaffPermission('walk_in'));
        $this->assertTrue($user->hasStaffPermission('payment'));

        $this->actingAs($this->admin)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('Lễ tân &amp; Thu ngân', false)
            ->assertSee('value="receptionist"', false)
            ->assertDontSee('value="cashier"', false);
    }

    public function test_qs20_qt15_maintenance_reduces_capacity_and_comparison_orders_by_revenue(): void
    {
        $booking = $this->checklistBooking();
        $booking->update(['status' => 'confirmed', 'payment_status' => 'paid']);
        $date = $booking->booking_date;
        \App\Models\CourtMaintenance::create(['court_id' => $this->court2->id, 'title' => 'Bảo trì',
            'start_datetime' => $date->copy()->setHour(10), 'end_datetime' => $date->copy()->setHour(11), 'status' => 'scheduled']);
        $reports = app(\App\Services\ReportService::class);
        $hour = $reports->occupancy($this->venue, $date, $date)['by_hour']->firstWhere('hour', '10:00');
        $this->assertEquals(60, $hour['available_minutes']);
        $this->assertEquals(60, $hour['booked_minutes']);
        $other = $this->venue->replicate()->fill(['slug' => 'comparison-empty']);
        $other->save();
        $rows = $reports->compareVenues(collect([$other, $this->venue]), $date, $date);
        $this->assertSame($this->venue->id, $rows->first()['venue_id']);
        $this->assertGreaterThan(0, $rows->first()['occupancy']);
        $this->assertEquals(0, $rows->last()['occupancy']);
    }

    public function test_nf01_password_is_hashed_and_search_escapes_user_text(): void
    {
        $this->assertNotSame('password123', $this->client1->password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password123', $this->client1->password));
        $xssPayload = '<script>alert("xss")</script>';
        $this->get(route('explore', ['q' => $xssPayload]))->assertOk()->assertSee($xssPayload)
            ->assertDontSee($xssPayload, false)->assertDontSee($this->venue->name);

        $sqlInjectionPayload = "' OR 1=1 --";
        $this->get(route('explore', ['q' => $sqlInjectionPayload]))
            ->assertOk()->assertDontSee($this->venue->name);
    }

    public function test_nf01_production_redirects_http_to_configured_https_url(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.env' => 'production', 'app.url' => 'https://gosport.test']);

        $this->withServerVariables(['HTTPS' => 'off', 'HTTP_HOST' => 'internal.test'])
            ->get('/login?next=profile')
            ->assertStatus(308)
            ->assertRedirect('https://gosport.test/login?next=profile');
    }

    public function test_c04_google_callback_reuses_existing_verified_email_account(): void
    {
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        \Illuminate\Support\Facades\Http::fake([
            'https://oauth2.googleapis.com/token' => \Illuminate\Support\Facades\Http::response(['access_token' => 'test-token']),
            'https://openidconnect.googleapis.com/v1/userinfo' => \Illuminate\Support\Facades\Http::response([
                'sub' => 'google-test-account', 'email' => $this->client1->email, 'email_verified' => true,
            ]),
        ]);
        $this->withSession(['social_oauth.google' => ['state' => 'test-state']])
            ->get(route('social.callback', ['provider' => 'google', 'state' => 'test-state', 'code' => 'test-code']))
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($this->client1);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $this->client1->id, 'provider_user_id' => 'google-test-account']);
        $this->assertSame(1, User::where('email', $this->client1->email)->count());
    }

    public function test_c04_google_does_not_link_existing_account_when_email_is_unverified(): void
    {
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        \Illuminate\Support\Facades\Http::fake([
            'https://oauth2.googleapis.com/token' => \Illuminate\Support\Facades\Http::response(['access_token' => 'test-token']),
            'https://openidconnect.googleapis.com/v1/userinfo' => \Illuminate\Support\Facades\Http::response([
                'sub' => 'google-unverified', 'email' => $this->client1->email, 'email_verified' => false,
            ]),
        ]);
        $this->withSession(['social_oauth.google' => ['state' => 'test-state']])
            ->get(route('social.callback', ['provider' => 'google', 'state' => 'test-state', 'code' => 'test-code']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('social');
        $this->assertGuest();
        $this->assertDatabaseMissing('social_accounts', ['provider_user_id' => 'google-unverified']);
    }

    public function test_qs11_cancelling_chain_cancels_future_sessions_only(): void
    {
        $booking = $this->checklistBooking();
        $contract = \App\Models\RecurringContract::create([
            'user_id' => $this->client1->id, 'venue_id' => $this->venue->id, 'court_id' => $this->court1->id,
            'frequency' => 'weekly', 'day_of_week' => $booking->booking_date->dayOfWeek,
            'start_time' => '10:00', 'end_time' => '11:00', 'start_date' => today(),
            'end_date' => today()->addWeeks(2), 'weekly_amount' => 0, 'status' => 'active',
        ]);
        $booking->update(['recurring_contract_id' => $contract->id]);
        $past = $booking->replicate()->fill(['booking_code' => 'QS11-PAST', 'check_in_token' => 'QS11-PAST-TOKEN',
            'status' => 'completed', 'booking_date' => today()->subDay()]);
        $past->save();
        $this->actingAs($this->admin)->post(route('admin.crm.contracts.cancel', $contract), ['reason' => 'Kết thúc lịch'])
            ->assertSessionHas('success');
        $this->assertSame('ended', $contract->fresh()->status);
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('completed', $past->fresh()->status);
    }

    public function test_kh19_reschedule_rejects_occupied_slot_and_notifies_on_success(): void
    {
        $booking = $this->checklistBooking();
        $date = $booking->booking_date->toDateString();
        app(BookingService::class)->createBooking($this->client2, $this->venue, $date, [
            ['court_id' => $this->court2->id, 'start_time' => '11:00', 'end_time' => '12:00'],
        ]);
        $data = ['court_id' => $this->court2->id, 'booking_date' => $date, 'start_time' => '11:00', 'admin_note' => 'Đổi lịch theo yêu cầu'];
        $this->actingAs($this->admin)->post(route('admin.bookings.reschedule', $booking), $data)
            ->assertSessionHas('error');
        $this->assertEquals($this->court1->id, $booking->items()->firstOrFail()->court_id);
        $this->post(route('admin.bookings.reschedule', $booking), array_replace($data, ['start_time' => '12:00']))
            ->assertSessionHas('success');
        $this->assertEquals($this->court2->id, $booking->items()->firstOrFail()->court_id);
        $this->assertTrue($this->client1->fresh()->notifications()->exists());
    }

    public function test_qt08_online_settlement_uses_configured_fee_rate(): void
    {
        config(['platform.fee_rate_percent' => 7]);
        $booking = $this->checklistBooking();
        $payment = app(BookingService::class)->recordPayment($booking, $this->admin, 100000, 'cash');
        $payment->update(['gateway' => 'vnpay']);
        $owner = User::factory()->create(['role' => 'owner']);
        $role = Role::firstOrCreate(['name' => 'owner'], ['display_name' => 'Chủ sân']);
        $owner->roles()->attach($role->id, ['venue_id' => $this->venue->id]);
        $this->actingAs($owner)->post(route('owner.financial-statements.store'), [
            'venue_id' => $this->venue->id, 'period_start' => today()->toDateString(), 'period_end' => today()->toDateString(),
        ])->assertRedirect();
        $statement = \App\Models\VenueFinancialStatement::firstOrFail();
        $this->assertEquals(7000, $statement->platform_fee);
        $this->assertEquals(93000, $statement->owner_net);
    }

    public function test_qt18_price_change_logs_actor_and_keeps_existing_booking_price(): void
    {
        $booking = $this->checklistBooking();
        $originalAmount = $booking->final_amount;
        $rule = $this->venue->pricingRules()->where('day_type', 'weekday')->where('start_time', '06:00:00')->firstOrFail();
        $originalRate = (float) $rule->price_per_hour;
        $this->actingAs($this->admin)->post(route('admin.pricing.update'), [
            'rules' => [['id' => $rule->id, 'price_per_hour' => 135000]],
        ])->assertSessionHas('success');
        $log = \App\Models\ActivityLog::where('action', 'pricing.updated')->sole();
        $this->assertEquals($this->admin->id, $log->actor_user_id);
        $this->assertEquals($originalRate, $log->before_data['price_per_hour']);
        $this->assertEquals(135000, $log->after_data['price_per_hour']);
        $this->assertSame($originalAmount, $booking->fresh()->final_amount);
    }

    public function test_customer_cancellation_uses_venue_refund_tiers(): void
    {
        $this->travelTo(Carbon::parse('2030-01-07 10:00:00'));
        $booking = $this->checklistBooking('2030-01-08');
        $this->venue->cancellationPolicies()->createMany([
            ['min_hours_before_start' => 2, 'refund_percentage' => 100],
            ['min_hours_before_start' => 1, 'refund_percentage' => 50],
        ]);
        $this->get(route('venues.show', $this->venue->slug))->assertOk()
            ->assertSee('Hủy trước ít nhất 2 giờ được hoàn 100%')
            ->assertSee('Hủy trước ít nhất 1 giờ được hoàn 50%');
        $service = app(BookingService::class);
        foreach (['08:00' => 100, '09:00' => 50, '09:30' => 0] as $time => $percentage) {
            $this->travelTo(Carbon::parse('2030-01-08 '.$time));
            $this->assertEquals($percentage, $service->cancellationPolicy($booking->fresh())['refund_percentage']);
        }
        $this->travelTo(Carbon::parse('2030-01-08 09:00'));
        $service->recordPayment($booking, $this->admin, 30000, 'cash');
        $this->actingAs($this->client1)->post(route('my-bookings.cancel', $booking), ['reason' => 'Đổi kế hoạch'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('refunds', ['booking_id' => $booking->id, 'amount' => 15000, 'status' => 'processed']);
        $this->assertDatabaseHas('wallet_accounts', ['user_id' => $this->client1->id, 'balance' => 15000]);
    }

    public function test_kh18_wallet_refund_is_credited_automatically(): void
    {
        $booking = $this->checklistBooking();
        $payment = app(BookingService::class)->recordPayment($booking, $this->admin, 30000, 'cash');
        $payment->update(['gateway' => 'wallet']);
        $wallet = \App\Models\WalletAccount::create(['user_id' => $this->client1->id, 'balance' => 10000]);
        $this->actingAs($this->client1)->post(route('my-bookings.cancel', $booking), ['reason' => 'Khách đổi kế hoạch'])
            ->assertSessionHas('success');
        $refund = \App\Models\Refund::where('booking_id', $booking->id)->sole();
        $this->assertEquals(40000, $wallet->fresh()->balance);
        $this->assertSame(1, $wallet->ledgerEntries()->where('type', 'refund')->count());
        $this->assertSame('processed', $refund->status);
        $this->assertNotNull($refund->processed_at);
        $this->assertNull($refund->processed_by_user_id);
        $this->post(route('my-bookings.cancel', $booking), ['reason' => 'Gửi lại'])->assertSessionHas('error');
        $this->assertEquals(40000, $wallet->fresh()->balance);
    }

    public function test_kh11_monthly_preview_identifies_conflict_and_preserves_end_of_month(): void
    {
        $this->travelTo(Carbon::parse('2030-01-25 08:00'));
        $this->checklistBooking('2030-01-31');
        $this->actingAs($this->client2)->post(route('recurring-bookings.preview'), [
            'venue_id' => $this->venue->id, 'court_id' => $this->court1->id,
            'frequency' => 'monthly', 'day_of_month' => 31, 'start_date' => '2030-01-31',
            'end_date' => '2030-03-31', 'start_time' => '10:00', 'end_time' => '11:00',
        ])->assertOk()
            ->assertViewHas('occurrences', fn ($rows) => array_column($rows, 'date') === ['2030-01-31', '2030-02-28', '2030-03-31'])
            ->assertViewHas('conflicts', fn ($rows) => array_column($rows, 'date') === ['2030-01-31']);
        $this->assertDatabaseCount('recurring_contracts', 0);
    }

    public function test_qs11_editing_chain_replaces_future_session_and_keeps_past_session(): void
    {
        $old = $this->checklistBooking();
        $day = $old->booking_date;
        $contract = \App\Models\RecurringContract::create([
            'user_id' => $this->client1->id, 'venue_id' => $this->venue->id, 'court_id' => $this->court1->id,
            'frequency' => 'weekly', 'day_of_week' => $day->dayOfWeek, 'start_time' => '10:00',
            'end_time' => '11:00', 'start_date' => $day, 'end_date' => $day, 'weekly_amount' => 0, 'status' => 'active',
        ]);
        $old->update(['recurring_contract_id' => $contract->id]);
        $past = $old->replicate()->fill(['booking_code' => 'QS11-EDIT-PAST', 'check_in_token' => 'QS11-EDIT-PREV',
            'status' => 'completed', 'booking_date' => today()->subDay()]);
        $past->save();
        $this->actingAs($this->admin)->put(route('admin.crm.contracts.update', $contract), [
            'court_id' => $this->court2->id, 'frequency' => 'weekly', 'day_of_week' => $day->dayOfWeek,
            'start_time' => '12:00', 'end_time' => '13:00',
        ])->assertSessionHas('success');
        $this->assertSame('completed', $past->fresh()->status);
        $this->assertSame('cancelled', $old->fresh()->status);
        $replacement = Booking::where('recurring_contract_id', $contract->id)->whereDate('booking_date', $day)
            ->where('status', '!=', 'cancelled')->sole();
        $item = $replacement->items()->sole();
        $this->assertEquals($this->court2->id, $item->court_id);
        $this->assertSame('12:00:00', $item->start_time);
    }

    public function test_kh03_distance_sort_orders_nearest_venue_and_search_works_without_location(): void
    {
        $this->venue->update(['latitude' => 21.0, 'longitude' => 105.0]);
        $far = $this->venue->replicate()->fill(['slug' => 'far-venue', 'name' => 'Sân xa', 'latitude' => 22.0]);
        $far->save();
        $this->get(route('explore', ['sort' => 'distance', 'latitude' => 21.0, 'longitude' => 105.0]))
            ->assertOk()->assertViewHas('venues', fn ($venues) => $venues->modelKeys() === [$this->venue->id, $far->id]
                && $venues->first()->distance_km === 0.0);
        $this->get(route('explore', ['q' => 'Sân xa']))->assertOk()
            ->assertViewHas('venues', fn ($venues) => $venues->modelKeys() === [$far->id]);
    }

    public function test_kh19_reprices_one_recurring_session_and_qs11_cancels_it_without_affecting_chain(): void
    {
        $date = now()->next(Carbon::MONDAY)->startOfDay();
        $booking = $this->checklistBooking($date->toDateString());
        $otherDate = $date->copy()->addWeek();
        $other = $this->checklistBooking($otherDate->toDateString());
        $contract = \App\Models\RecurringContract::create([
            'user_id' => $this->client1->id, 'venue_id' => $this->venue->id, 'court_id' => $this->court1->id,
            'frequency' => 'weekly', 'day_of_week' => $date->dayOfWeek, 'start_time' => '10:00',
            'end_time' => '11:00', 'start_date' => $date, 'end_date' => $otherDate, 'weekly_amount' => 0, 'status' => 'active',
        ]);
        foreach ([$booking, $other] as $session) {
            $session->update(['recurring_contract_id' => $contract->id]);
        }
        app(BookingService::class)->recordPayment($booking, $this->admin, 30000, 'cash');
        $this->actingAs($this->admin)->post(route('admin.bookings.reschedule', $booking), [
            'court_id' => $this->court2->id, 'booking_date' => $date->toDateString(), 'start_time' => '18:00', 'admin_note' => 'Đổi lịch theo yêu cầu',
        ])->assertSessionHas('success');
        $changed = $booking->fresh();
        $this->assertEquals(200000, $changed->items()->sole()->amount);
        $this->assertEquals(200000, $changed->final_amount);
        $this->assertEquals(30000, $changed->paidAmount());
        $this->assertEquals(170000, $changed->outstandingAmount());
        $this->assertSame('partially_paid', $changed->payment_status);
        $this->assertEquals($contract->id, $changed->recurring_contract_id);

        $this->post(route('admin.bookings.cancel', $booking), ['reason' => 'Chỉ hủy một buổi'])->assertSessionHas('success');
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('confirmed', $other->fresh()->status);
        $this->assertSame('10:00:00', $other->items()->sole()->start_time);
        $this->assertEquals(120000, $other->fresh()->final_amount);
        $this->assertSame('active', $contract->fresh()->status);
    }

    public function test_kh19_rejects_price_change_when_new_total_is_below_collected_amount(): void
    {
        $date = now()->next(Carbon::MONDAY)->toDateString();
        $service = app(BookingService::class);
        $booking = $service->createBooking($this->client1, $this->venue, $date, [
            ['court_id' => $this->court1->id, 'start_time' => '18:00', 'end_time' => '19:00'],
        ]);
        $service->recordPayment($booking, $this->admin, 150000, 'cash');
        $this->actingAs($this->admin)->post(route('admin.bookings.reschedule', $booking), [
            'court_id' => $this->court2->id, 'booking_date' => $date, 'start_time' => '10:00', 'admin_note' => 'Đổi lịch theo yêu cầu',
        ])->assertSessionHas('error');
        $this->assertEquals(200000, $booking->fresh()->final_amount);
        $this->assertSame('18:00:00', $booking->items()->sole()->start_time);
        $this->assertEquals(150000, $booking->fresh()->paidAmount());
    }

    public function test_kh19_reduces_unpaid_order_and_pending_cash_amount(): void
    {
        $date = now()->next(Carbon::MONDAY)->toDateString();
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, $date, [
            ['court_id' => $this->court1->id, 'start_time' => '18:00', 'end_time' => '19:00'],
        ]);
        $this->actingAs($this->admin)->post(route('admin.bookings.reschedule', $booking), [
            'court_id' => $this->court2->id, 'booking_date' => $date, 'start_time' => '10:00', 'admin_note' => 'Đổi lịch theo yêu cầu',
        ])->assertSessionHas('success');
        $this->assertEquals(120000, $booking->fresh()->outstandingAmount());
        $this->assertEquals(120000, $booking->paymentTransactions()->where('status', 'pending')->sole()->amount);
    }

    public function test_qs22_customer_cancellation_reaches_the_venue_admin_inbox(): void
    {
        $booking = $this->checklistBooking();
        $this->actingAs($this->client1)->post(route('my-bookings.cancel', $booking), [
            'reason' => 'Kiểm tra thông báo hủy',
        ])->assertSessionHas('success');
        $this->post(route('logout'));
        $this->actingAs($this->admin)->getJson(route('admin.notifications.index'))->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('items.0.booking_id', $booking->id)
            ->assertJsonPath('items.0.message', "Khách đã hủy đơn {$booking->booking_code}: Kiểm tra thông báo hủy");
    }

    public function test_venue_share_metadata_uses_canonical_url_and_absolute_image(): void
    {
        $this->venue->update(['featured_image' => '/images/venue.jpg']);
        $url = route('venues.show', $this->venue->slug);
        $this->get($url.'?date='.today()->toDateString())
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'">', false)
            ->assertSee('<meta property="og:title" content="'.e($this->venue->name.' | GoSport - Đặt sân cầu lông').'">', false)
            ->assertSee('<meta property="og:image" content="'.url('/images/venue.jpg').'">', false);
    }

    /**
     * Test 1: End-to-end full life cycle
     * Admin creates court & price -> Client finds court -> Client books & receives code
     * -> Admin sees booking -> Admin cancels booking -> Slot re-appears as available.
     */
    public function test_end_to_end_full_flow(): void
    {
        // Step 1: Admin adds a new child court and configures a new price rule
        $this->actingAs($this->admin);

        $addCourtResponse = $this->post(route('admin.courts.store', $this->venue->id), [
            'court_number' => 3,
            'name' => 'Sân 3 - Li-Ning Speed',
            'surface_type' => 'Li-Ning Standard',
        ]);
        $addCourtResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('courts', ['venue_id' => $this->venue->id, 'court_number' => 3]);

        $addPriceResponse = $this->post(route('admin.pricing.storeRule'), [
            'venue_id' => $this->venue->id,
            'name' => 'Khung giờ đêm',
            'day_type' => 'weekday',
            'start_time' => '22:00',
            'end_time' => '23:00',
            'price_per_hour' => 160000,
            'is_peak' => 0,
        ]);
        $addPriceResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('court_pricing_rules', ['venue_id' => $this->venue->id, 'name' => 'Khung giờ đêm']);

        // Step 2: Client searches and finds the venue
        $this->post(route('logout'));
        $this->actingAs($this->client1);

        $searchResponse = $this->get(route('explore', ['q' => 'Cầu Giấy']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('GoSport Arena Cầu Giấy');

        // Step 3: Client books slot for tomorrow: 18:00 - 20:00 (2 hours)
        $bookingDate = Carbon::tomorrow()->toDateString();
        $isWeekend = Carbon::parse($bookingDate)->isWeekend();
        $expectedHourlyRate = $isWeekend ? 190000.00 : 200000.00;
        $expectedTotal = $expectedHourlyRate * 2.0;

        $bookResponse = $this->post(route('booking.submit'), [
            'venue_id' => $this->venue->id,
            'booking_date' => $bookingDate,
            'slots' => [
                ['court_id' => $this->court1->id, 'start_time' => '18:00:00', 'end_time' => '19:00:00'],
                ['court_id' => $this->court1->id, 'start_time' => '19:00:00', 'end_time' => '20:00:00'],
            ],
            'notes' => 'Kiểm thử đặt sân end-to-end',
        ]);

        $booking = Booking::where('user_id', $this->client1->id)->latest()->first();
        $this->assertNotNull($booking);
        $bookResponse->assertRedirect(route('my-bookings.show', $booking->booking_code));

        // Verify booking properties
        $this->assertEquals('confirmed', $booking->status);
        $this->assertEquals('unpaid', $booking->payment_status);
        $this->assertEquals('pay_at_venue', $booking->payment_method);
        $this->assertEquals($expectedTotal, (float) $booking->final_amount);
        $this->assertCount(2, $booking->items);

        // Verify slot is now NOT available
        $availabilityService = app(CourtAvailabilityService::class);
        $this->assertFalse($availabilityService->isSlotAvailable($this->court1->id, $bookingDate, '18:00:00', '19:00:00'));

        // Step 4: Admin views booking in admin list
        $this->post(route('logout'));
        $this->actingAs($this->admin);

        $adminBookingsResponse = $this->get(route('admin.bookings.index', ['date' => $bookingDate]));
        $adminBookingsResponse->assertStatus(200);
        $adminBookingsResponse->assertSee($booking->booking_code);

        // Step 5: Admin cancels the booking
        $cancelResponse = $this->post(route('admin.bookings.cancel', $booking->id), [
            'reason' => 'Khách hủy theo yêu cầu qua điện thoại',
        ]);
        $cancelResponse->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals('cancelled', $booking->status);
        $this->assertEquals('unpaid', $booking->payment_status); // payment status stays separated

        // Check history log was created
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'new_status' => 'cancelled',
            'changed_by_user_id' => $this->admin->id,
        ]);

        // Step 6: Verify slot is immediately released and available again!
        $this->assertTrue($availabilityService->isSlotAvailable($this->court1->id, $bookingDate, '18:00:00', '19:00:00'));
        $this->assertTrue($availabilityService->isSlotAvailable($this->court1->id, $bookingDate, '19:00:00', '20:00:00'));
    }

    /**
     * Test 2: Adjacent time slots vs overlapping time slots
     * Two adjacent bookings (e.g., 08:00 - 09:00 and 09:00 - 10:00) are allowed.
     * Overlapping slots (e.g., 08:30 - 09:30) must be rejected.
     */
    public function test_adjacent_slots_allowed_and_overlapping_rejected(): void
    {
        $bookingDate = Carbon::tomorrow()->toDateString();
        $bookingService = app(BookingService::class);

        // 1. Client 1 books 08:00:00 - 09:00:00
        $booking1 = $bookingService->createBooking($this->client1, $this->venue, $bookingDate, [
            ['court_id' => $this->court1->id, 'start_time' => '08:00:00', 'end_time' => '09:00:00'],
        ]);
        $this->assertEquals('confirmed', $booking1->status);

        // 2. Client 2 books adjacent slot 09:00:00 - 10:00:00 on the SAME court -> MUST SUCCEED
        $booking2 = $bookingService->createBooking($this->client2, $this->venue, $bookingDate, [
            ['court_id' => $this->court1->id, 'start_time' => '09:00:00', 'end_time' => '10:00:00'],
        ]);
        $this->assertEquals('confirmed', $booking2->status);

        // 3. Client 2 attempts to book overlapping slot 08:30:00 - 09:30:00 -> MUST THROW EXCEPTION
        $this->expectException(Exception::class);
        $bookingService->createBooking($this->client2, $this->venue, $bookingDate, [
            ['court_id' => $this->court1->id, 'start_time' => '08:30:00', 'end_time' => '09:30:00'],
        ]);
    }

    /**
     * Burst of competing booking attempts on the same court and slot: only one succeeds.
     */
    public function test_double_booking_same_slot_rejected(): void
    {
        $bookingDate = Carbon::tomorrow()->toDateString();
        $bookingService = app(BookingService::class);

        // 1. First booking succeeds
        $booking1 = $bookingService->createBooking($this->client1, $this->venue, $bookingDate, [
            ['court_id' => $this->court1->id, 'start_time' => '10:00:00', 'end_time' => '11:00:00'],
        ]);
        $this->assertNotNull($booking1);

        // Exercise a burst of competing customer submissions against the same
        // court and interval. Every request after the first must be rejected.
        $contenders = [$this->client2];
        for ($index = 3; $index <= 20; $index++) {
            $contenders[] = User::create([
                'name' => "Client {$index}",
                'email' => "client{$index}@gosport.vn",
                'phone' => '091100'.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
                'password' => 'password123',
                'role' => 'client',
            ]);
        }

        foreach ($contenders as $contender) {
            try {
                $bookingService->createBooking($contender, $this->venue, $bookingDate, [
                    ['court_id' => $this->court1->id, 'start_time' => '10:00:00', 'end_time' => '11:00:00'],
                ]);
                $this->fail('A competing booking for an occupied court slot should be rejected.');
            } catch (\App\Exceptions\SlotUnavailable $exception) {
                $this->assertStringContainsString('không khả dụng', $exception->getMessage());
            }
        }

        $this->assertEquals(1, Booking::whereDate('booking_date', $bookingDate)->whereHas('items', function ($q) {
            $q->where('court_id', $this->court1->id)
                ->where('start_time', '10:00:00');
        })->count());
    }

    public function test_booking_and_admin_calendars_stay_under_two_seconds_for_many_courts(): void
    {
        $courtTypeId = $this->court1->court_type_id;
        for ($number = 3; $number <= 40; $number++) {
            Court::create([
                'venue_id' => $this->venue->id,
                'court_number' => $number,
                'name' => "Sân {$number}",
                'court_type_id' => $courtTypeId,
            ]);
        }

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $sql = strtolower($query->sql);
            if (str_contains($sql, 'venue_holidays') || str_contains($sql, 'court_pricing_rules')) {
                $queries[] = $sql;
            }
        });

        $startedAt = microtime(true);
        $response = $this->get(route('venues.show', $this->venue->slug));
        $durationSeconds = microtime(true) - $startedAt;

        $response->assertOk();
        $this->assertLessThan(2.0, $durationSeconds, 'Calendar response exceeded the 2-second target.');
        $holidayQueries = array_filter($queries, fn (string $sql) => str_contains($sql, 'venue_holidays'));
        $pricingQueries = array_filter($queries, fn (string $sql) => str_contains($sql, 'court_pricing_rules'));
        $this->assertLessThanOrEqual(1, count($holidayQueries), 'Holiday lookup should be shared across all courts and slots.');
        $this->assertLessThanOrEqual(1, count($pricingQueries), 'Pricing rules should be shared across all courts and slots.');

        $adminStartedAt = microtime(true);
        $this->actingAs($this->admin)
            ->get(route('admin.schedule.index', ['venue_id' => $this->venue->id]))
            ->assertOk();
        $adminDurationSeconds = microtime(true) - $adminStartedAt;
        $this->assertLessThan(2.0, $adminDurationSeconds, 'Admin schedule response exceeded the 2-second target.');
    }

    /**
     * Test 4: Security - Client cannot access admin routes
     */
    public function test_client_cannot_access_admin_portal(): void
    {
        // 1. Unauthenticated guest -> redirected to login
        $guestResponse = $this->get(route('admin.dashboard'));
        $guestResponse->assertRedirect(route('login'));

        // 2. Authenticated client -> 403 Forbidden
        $this->actingAs($this->client1);
        $clientResponse = $this->get(route('admin.dashboard'));
        $clientResponse->assertStatus(403);

        $clientVenuesResponse = $this->get(route('admin.venues.index'));
        $clientVenuesResponse->assertStatus(403);

        $clientBookingsResponse = $this->get(route('admin.bookings.index'));
        $clientBookingsResponse->assertStatus(403);
    }

    /**
     * Test 5: Security - Client cannot view other clients' bookings
     */
    public function test_client_cannot_view_other_clients_bookings(): void
    {
        $bookingDate = Carbon::tomorrow()->toDateString();
        $bookingService = app(BookingService::class);

        // Client 1 creates a booking
        $booking1 = $bookingService->createBooking($this->client1, $this->venue, $bookingDate, [
            ['court_id' => $this->court1->id, 'start_time' => '14:00:00', 'end_time' => '15:00:00'],
        ]);

        // Client 2 attempts to view Client 1's booking
        $this->actingAs($this->client2);

        $response = $this->get(route('my-bookings.show', $booking1->booking_code));
        $response->assertStatus(404);

        $cancelResponse = $this->post(route('my-bookings.cancel', $booking1->booking_code), [
            'reason' => 'Hack attempt',
        ]);
        $cancelResponse->assertStatus(404);

        // Client 1 CAN view their own booking
        $this->post(route('logout'));
        $this->actingAs($this->client1);
        $ownerResponse = $this->get(route('my-bookings.show', $booking1->booking_code));
        $ownerResponse->assertStatus(200);
        $ownerResponse->assertSee($booking1->booking_code);
    }

    /**
     * Test 6: Registration creates client role and guest can search venues
     */
    public function test_registration_creates_client_and_guest_can_search(): void
    {
        // Guest can view homepage and explore
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee($this->venue->name);

        Notification::fake();
        // Public registration creates user with client role
        $registerResponse = $this->post(route('register'), [
            'name' => 'Nguyễn Văn Mới',
            'email' => 'newclient@gosport.vn',
            'phone' => '0987654321',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $registerResponse->assertRedirect(route('register.challenge'));
        $this->assertDatabaseMissing('users', ['email' => 'newclient@gosport.vn']);
        $code = Notification::sent(new AnonymousNotifiable, RegistrationCode::class)->sole()->code;
        $this->post(route('register.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('register.verify'), ['code' => $code])->assertRedirect(route('home'));

        $newUser = User::where('email', 'newclient@gosport.vn')->first();
        $this->assertNotNull($newUser);
        $this->assertEquals('client', $newUser->role);
        $this->assertTrue($newUser->isClient());
        $this->assertFalse($newUser->isAdmin());
    }

    /**
     * Test 7: Booking validation - Past dates and times are rejected
     */
    public function test_booking_past_datetime_is_rejected(): void
    {
        $this->actingAs($this->client1);

        // Past date
        $pastDate = Carbon::yesterday()->toDateString();
        $response = $this->post(route('booking.submit'), [
            'venue_id' => $this->venue->id,
            'booking_date' => $pastDate,
            'slots' => [
                ['court_id' => $this->court1->id, 'start_time' => '10:00:00', 'end_time' => '11:00:00'],
            ],
        ]);
        $response->assertSessionHasErrors('booking_date');
    }

    /**
     * Test 8: Booking validation - Outside operating hours is rejected
     */
    public function test_booking_outside_operating_hours_is_rejected(): void
    {
        $bookingDate = Carbon::tomorrow()->toDateString();
        $bookingService = app(BookingService::class);

        // Venue operates from 06:00 to 23:00. Attempt 04:00 - 05:00.
        $caught = false;
        try {
            $bookingService->createBooking($this->client1, $this->venue, $bookingDate, [
                ['court_id' => $this->court1->id, 'start_time' => '04:00:00', 'end_time' => '05:00:00'],
            ]);
        } catch (Exception $e) {
            $caught = true;
        }

        $this->assertTrue($caught, 'Booking outside operating hours should be rejected.');
    }

    /**
     * Test 9: Deactivated court or venue rejects bookings
     */
    public function test_deactivated_court_rejects_booking(): void
    {
        // Deactivate court 2
        $this->court2->update(['is_active' => false]);

        $bookingDate = Carbon::tomorrow()->toDateString();
        $bookingService = app(BookingService::class);

        $caught = false;
        try {
            $bookingService->createBooking($this->client1, $this->venue, $bookingDate, [
                ['court_id' => $this->court2->id, 'start_time' => '14:00:00', 'end_time' => '15:00:00'],
            ]);
        } catch (Exception $e) {
            $caught = true;
        }

        $this->assertTrue($caught, 'Booking on deactivated court should be rejected.');
    }
}
