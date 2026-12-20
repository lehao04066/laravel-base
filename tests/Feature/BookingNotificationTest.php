<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\GatewaySettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmed_booking_notifies_only_its_customer_and_can_be_read(): void
    {
        [$customer, $other, $venue, $court] = $this->fixtures();
        $booking = app(BookingService::class)->createBooking($customer, $venue, now()->addDay()->toDateString(), [
            ['court_id' => $court->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ], paymentMethod: 'pay_at_venue');

        $this->assertSame('confirmed', $booking->status);
        $this->assertSame(1, $customer->unreadNotifications()->count());
        $this->assertSame(0, $other->notifications()->count());
        $this->actingAs($customer)->get(route('inbox'))->assertOk()
            ->assertSee('1 chưa đọc')->assertSee('0 đã đọc')->assertSee($booking->booking_code);
        $this->post(route('inbox.read'))->assertRedirect();
        $this->get(route('inbox'))->assertOk()->assertSee('0 chưa đọc')->assertSee('1 đã đọc');
    }

    public function test_gateway_notifies_only_after_confirmation_and_only_once(): void
    {
        [$customer, , $venue, $court] = $this->fixtures();
        $booking = app(BookingService::class)->createBooking($customer, $venue, now()->addDay()->toDateString(), [
            ['court_id' => $court->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ], paymentMethod: 'vnpay');
        $this->assertSame(0, $customer->notifications()->count());
        $payment = $booking->paymentTransactions()->sole();
        $gateway = app(GatewaySettlementService::class);
        $gateway->apply($payment, true, [], 'test-1', 'test', null);
        $gateway->apply($payment, true, [], 'test-1', 'test', null);
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame(1, $customer->notifications()->count());
    }

    public function test_opening_confirmation_marks_it_read_and_redirects_to_its_booking(): void
    {
        [$customer, $other, $venue, $court] = $this->fixtures();
        $booking = app(BookingService::class)->createBooking($customer, $venue, now()->addDay()->toDateString(), [
            ['court_id' => $court->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ], paymentMethod: 'pay_at_venue');
        $notification = $customer->notifications()->sole();

        $this->actingAs($customer)->get(route('inbox'))->assertOk()
            ->assertSee(route('inbox.open', $notification->id))->assertSee('Xem chi tiết đơn');
        $this->actingAs($other)->post(route('inbox.open', $notification->id))->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);
        $this->actingAs($customer)->post(route('inbox.open', $notification->id))
            ->assertRedirect(route('my-bookings.show', $booking->booking_code));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    private function fixtures(): array
    {
        $customer = User::factory()->create(['role' => 'client']);
        $other = User::factory()->create(['role' => 'client']);
        $venue = Venue::create([
            'name' => 'Sân thử', 'slug' => 'san-thu', 'address' => 'Hà Nội',
            'district' => 'Cầu Giấy', 'city' => 'Hà Nội', 'phone' => '02438886666',
            'opening_time' => '06:00:00', 'closing_time' => '23:00:00', 'is_active' => true,
        ]);
        for ($day = 0; $day < 7; $day++) {
            OperatingHour::create(['venue_id' => $venue->id, 'day_of_week' => $day,
                'open_time' => '06:00:00', 'close_time' => '23:00:00', 'is_closed' => false]);
        }
        $court = Court::create(['venue_id' => $venue->id, 'court_number' => 1,
            'name' => 'Sân 1', 'surface_type' => 'Standard', 'is_active' => true]);

        return [$customer, $other, $venue, $court];
    }
}
