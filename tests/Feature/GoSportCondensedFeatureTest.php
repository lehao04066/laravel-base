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

    public function test_vnpay_return_is_read_only_and_ipn_retries_settle_once(): void
    {
        config(['services.vnpay.hash_secret' => 'local-test-key']);
        $booking = app(BookingService::class)->createBooking($this->client1, $this->venue, now()->addDay()->toDateString(), [
            ['court_id' => $this->court1->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ], paymentMethod: 'vnpay', paymentMode: 'full');
        $payment = $booking->paymentTransactions()->sole();
        $params = ['vnp_Amount' => (int) $payment->amount * 100, 'vnp_ResponseCode' => '00', 'vnp_TransactionNo' => '1001', 'vnp_TransactionStatus' => '00', 'vnp_TxnRef' => $payment->transaction_code];
        $params['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($params), 'local-test-key');
        $this->get(route('vnpay.return', $params))->assertRedirect();
        $this->assertSame('pending_payment', $booking->fresh()->status);
        $this->getJson(route('vnpay.ipn', $params))->assertJsonPath('RspCode', '00');
        $this->getJson(route('vnpay.ipn', $params))->assertJsonPath('RspCode', '02');
        $this->assertEquals($booking->final_amount, $booking->fresh()->paidAmount());
        $this->assertDatabaseCount('invoices', 1);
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
        $this->get(route('explore', $filters))->assertOk()->assertViewHas('venues', fn ($v) => $v->count() === 1);
        foreach ([$this->court1, $this->court2] as $booked) {
            app(BookingService::class)->createBooking($this->client1, $this->venue, $filters['date'], [
                ['court_id' => $booked->id, 'start_time' => '10:00', 'end_time' => '11:00'],
            ]);
        }
        $this->get(route('explore', $filters))->assertOk()->assertViewHas('venues', fn ($v) => $v->isEmpty())
            ->assertSee('Khung giờ gần nhất cùng ngày')->assertSee('Sân lân cận')->assertSee('Cụm sân gần nhất còn trống đúng giờ');
        $this->get(route('explore', ['q' => '%']))->assertSee('Không tìm thấy cụm sân phù hợp');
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

    public function test_venue_share_metadata_uses_canonical_url_and_absolute_image(): void
    {
        $this->venue->update(['featured_image' => '/images/venue.jpg']);
        $url = route('venues.show', $this->venue->slug);
        $this->get($url.'?date='.today()->toDateString())
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'">', false)
            ->assertSee('<meta property="og:title" content="'.e($this->venue->name).'">', false)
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
