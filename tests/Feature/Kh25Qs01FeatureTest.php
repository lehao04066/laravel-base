<?php

namespace Tests\Feature;

use App\Mail\VenueComplaintSubmitted;
use App\Models\Amenity;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Role;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueComplaint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class Kh25Qs01FeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $venueAdmin;

    private User $otherVenueAdmin;

    private User $customer;

    private Venue $venue;

    private Venue $otherVenue;

    private Amenity $wifi;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::query()->firstOrCreate(
            ['name' => 'admin'],
            ['display_name' => 'Quản trị viên sân']
        );

        $this->superAdmin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $this->venueAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->otherVenueAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->customer = User::factory()->create(['role' => 'client', 'is_active' => true]);

        $this->venue = $this->createVenue('GoSport Cầu Giấy', 'gosport-cau-giay');
        $this->otherVenue = $this->createVenue('GoSport Hà Đông', 'gosport-ha-dong');

        $this->venueAdmin->roles()->attach($adminRole->id, ['venue_id' => $this->venue->id]);
        $this->otherVenueAdmin->roles()->attach($adminRole->id, ['venue_id' => $this->otherVenue->id]);

        $this->wifi = Amenity::create(['name' => 'Wi-Fi', 'icon' => 'wifi']);
    }

    public function test_kh25_routes_complaint_to_correct_venue_admin_and_super_admin(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.password' => 'test-app-password']);
        Mail::fake();
        $response = $this->actingAs($this->customer)->post(route('support.store'), [
            'venue_id' => $this->venue->id,
            'category' => 'facility',
            'subject' => 'Đèn sân bị chói',
            'message' => 'Đèn sân số 2 bị chói và ảnh hưởng đến trận đấu.',
        ]);

        $response->assertSessionHas('success');
        $complaint = VenueComplaint::query()->firstOrFail();

        $this->assertDatabaseHas('venue_complaint_recipients', [
            'venue_complaint_id' => $complaint->id,
            'user_id' => $this->venueAdmin->id,
            'recipient_type' => 'venue_admin',
        ]);
        $this->assertDatabaseHas('venue_complaint_recipients', [
            'venue_complaint_id' => $complaint->id,
            'user_id' => $this->superAdmin->id,
            'recipient_type' => 'super_admin',
        ]);
        $this->assertDatabaseMissing('venue_complaint_recipients', [
            'venue_complaint_id' => $complaint->id,
            'user_id' => $this->otherVenueAdmin->id,
        ]);
        Mail::assertSent(VenueComplaintSubmitted::class, 2);
        Mail::assertSent(VenueComplaintSubmitted::class, fn (VenueComplaintSubmitted $mail): bool => $mail->hasTo($this->venueAdmin->email));
        Mail::assertSent(VenueComplaintSubmitted::class, fn (VenueComplaintSubmitted $mail): bool => $mail->hasTo($this->superAdmin->email));
        Mail::assertNotSent(VenueComplaintSubmitted::class, fn (VenueComplaintSubmitted $mail): bool => $mail->hasTo($this->otherVenueAdmin->email));

        $this->actingAs($this->venueAdmin)
            ->get(route('admin.complaints.index'))
            ->assertOk()
            ->assertSee('Đèn sân bị chói');

        $this->actingAs($this->otherVenueAdmin)
            ->get(route('admin.complaints.index'))
            ->assertOk()
            ->assertDontSee('Đèn sân bị chói');

        $this->actingAs($this->otherVenueAdmin)
            ->patch(route('admin.complaints.respond', $complaint), [
                'status' => 'resolved',
                'response' => 'Phản hồi không hợp lệ vì sai phạm vi.',
            ])
            ->assertNotFound();

        $this->actingAs($this->superAdmin)
            ->get(route('admin.complaints.index'))
            ->assertOk()
            ->assertSee('Đèn sân bị chói');
    }

    public function test_kh25_assigned_admin_can_respond_and_customer_can_read_response(): void
    {
        $complaint = $this->createComplaint();
        $complaint->recipients()->create([
            'user_id' => $this->venueAdmin->id,
            'recipient_type' => 'venue_admin',
        ]);

        $this->actingAs($this->venueAdmin)
            ->patch(route('admin.complaints.respond', $complaint), [
                'status' => 'resolved',
                'response' => 'Cụm sân đã điều chỉnh lại góc chiếu của đèn.',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('venue_complaints', [
            'id' => $complaint->id,
            'status' => 'resolved',
            'responded_by' => $this->venueAdmin->id,
        ]);
        $this->assertDatabaseHas('venue_complaint_histories', [
            'venue_complaint_id' => $complaint->id,
            'actor_user_id' => $this->venueAdmin->id,
            'to_status' => 'resolved',
        ]);

        $this->actingAs($this->customer)
            ->get(route('support.index'))
            ->assertOk()
            ->assertSee('Cụm sân đã điều chỉnh lại góc chiếu của đèn.');
    }

    public function test_kh25_saves_assignment_but_reports_when_real_email_is_not_configured(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();

        $this->actingAs($this->customer)->post(route('support.store'), [
            'venue_id' => $this->venue->id,
            'category' => 'payment',
            'subject' => 'Cần kiểm tra thanh toán',
            'message' => 'Tôi cần quản trị viên kiểm tra khoản thanh toán này.',
        ])->assertSessionHas('warning');

        $this->assertDatabaseCount('venue_complaints', 1);
        $this->assertDatabaseCount('venue_complaint_recipients', 2);
        Mail::assertNothingSent();
    }

    public function test_kh25_complaint_from_booking_prefills_and_persists_the_owned_booking_details(): void
    {
        $court = Court::create([
            'venue_id' => $this->venue->id,
            'court_number' => 7,
            'name' => 'Sân liên kết khiếu nại',
            'is_active' => true,
        ]);
        $booking = $this->createConfirmedBooking($court, '2026-12-30', '16:00:00', '17:00:00');

        $this->actingAs($this->customer)
            ->get(route('support.index', ['booking_id' => $booking->id]))
            ->assertOk()
            ->assertSee('value="'.$booking->id.'"', false)
            ->assertSee('Sân liên kết khiếu nại')
            ->assertSee('16:00')
            ->assertSee('17:00');

        $this->post(route('support.store'), [
            'booking_id' => $booking->id,
            'venue_id' => $this->otherVenue->id,
            'category' => 'other',
            'subject' => 'Sân bị lỗi khi nhận sân',
            'message' => 'Tôi cần hỗ trợ về tình trạng sân lúc nhận sân.',
        ])->assertSessionHas('warning');

        $this->assertDatabaseHas('venue_complaints', [
            'booking_id' => $booking->id,
            'venue_id' => $this->venue->id,
            'category' => 'booking',
        ]);
    }

    public function test_kh25_customer_cannot_prefill_another_customers_booking(): void
    {
        $court = Court::create([
            'venue_id' => $this->venue->id,
            'court_number' => 8,
            'name' => 'Sân riêng tư',
            'is_active' => true,
        ]);
        $booking = $this->createConfirmedBooking($court, '2026-12-30', '17:00:00', '18:00:00');
        $otherCustomer = User::factory()->create(['role' => 'client', 'is_active' => true]);
        $booking->update(['user_id' => $otherCustomer->id]);

        $this->actingAs($this->customer)
            ->get(route('support.index', ['booking_id' => $booking->id]))
            ->assertNotFound();
    }

    public function test_kh25_rejects_invalid_payload_on_server(): void
    {
        $this->actingAs($this->customer)
            ->post(route('support.store'), [
                'venue_id' => $this->venue->id,
                'category' => 'unknown',
                'subject' => '',
                'message' => 'ngắn',
            ])
            ->assertSessionHasErrors(['category', 'subject', 'message']);

        $this->assertDatabaseCount('venue_complaints', 0);
    }

    public function test_qs01_venue_admin_can_update_only_assigned_venue_with_amenities_and_rules(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->venueAdmin)->put(route('admin.venues.update', $this->venue), [
            'name' => 'GoSport Cầu Giấy Mới',
            'address' => '26 Phạm Văn Đồng',
            'district' => 'Cầu Giấy',
            'city' => 'Hà Nội',
            'phone' => '0912345678',
            'email' => 'causay@gosport.vn',
            'featured_image' => UploadedFile::fake()->image('venue.jpg', 1200, 800),
            'description' => 'Cụm sân vừa được nâng cấp.',
            'house_rules' => "Mang giày cầu lông.\nKhông hút thuốc trong sân.",
            'opening_time' => '05:30',
            'closing_time' => '22:30',
            'minimum_booking_minutes' => 120,
            'maximum_advance_days' => 14,
            'cancellation_cutoff_hours' => 12,
            'cancellation_refund_percentage' => 75,
            'amenity_ids' => [$this->wifi->id],
        ]);

        $response->assertSessionHas('success');
        $this->venue->refresh();

        $this->assertSame('GoSport Cầu Giấy', $this->venue->name);
        $this->assertSame('GoSport Cầu Giấy Mới', $this->venue->pending_changes['name']);
        $this->assertSame('05:30:00', $this->venue->opening_time);
        $this->assertSame('22:30:00', $this->venue->closing_time);
        $this->assertSame(120, $this->venue->minimum_booking_minutes);
        $this->assertSame(14, $this->venue->maximum_advance_days);
        $this->assertSame(12, $this->venue->cancellation_cutoff_hours);
        $this->assertSame('75.00', $this->venue->cancellation_refund_percentage);
        $this->assertStringContainsString('Không hút thuốc', $this->venue->house_rules);
        $this->assertTrue($this->venue->amenities()->whereKey($this->wifi->id)->exists());

        $storedPath = ltrim(str_replace('/storage/', '', (string) $this->venue->getRawOriginal('featured_image')), '/');
        Storage::disk('public')->assertExists($storedPath);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.venues.approve', $this->venue))
            ->assertSessionHas('success');

        $this->venue->refresh();
        $this->assertSame('GoSport Cầu Giấy Mới', $this->venue->name);
        $this->assertNull($this->venue->pending_changes);

        $this->actingAs($this->venueAdmin)
            ->get(route('admin.venues.edit', $this->otherVenue))
            ->assertNotFound();

        $this->actingAs($this->venueAdmin)
            ->put(route('admin.venues.update', $this->otherVenue), $this->validVenuePayload('Không được sửa'))
            ->assertNotFound();

        $this->assertSame('GoSport Hà Đông', $this->otherVenue->fresh()->name);
    }

    public function test_qs01_server_rejects_closing_time_before_opening_time(): void
    {
        $payload = $this->validVenuePayload('Tên không được lưu');
        $payload['opening_time'] = '22:00';
        $payload['closing_time'] = '06:00';

        $this->actingAs($this->venueAdmin)
            ->put(route('admin.venues.update', $this->venue), $payload)
            ->assertSessionHasErrors('closing_time');

        $this->assertSame('GoSport Cầu Giấy', $this->venue->fresh()->name);
    }

    public function test_qs02_prevents_deleting_a_court_with_a_future_booking(): void
    {
        $court = Court::create([
            'venue_id' => $this->venue->id,
            'court_number' => 1,
            'name' => 'Sân có lịch tương lai',
            'is_active' => true,
        ]);
        $booking = $this->createConfirmedBooking($court, now()->addDays(2)->toDateString(), '10:00:00', '11:00:00');

        $this->actingAs($this->venueAdmin)
            ->delete(route('admin.courts.destroy', $court), [
                'effective_at' => now()->addHour()->toDateString().'T'.now()->addHour()->format('H:i'),
                'reason' => 'Kiểm tra ngăn xóa sân có đơn',
            ])
            ->assertSessionHasErrors('court');

        $this->assertDatabaseHas('courts', ['id' => $court->id]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);
    }

    public function test_qs02_venue_admin_can_create_and_edit_court_details(): void
    {
        $this->actingAs($this->venueAdmin)
            ->get(route('admin.venues.edit', $this->venue))
            ->assertOk()
            ->assertSee('name="environment"', false)
            ->assertSee('value="indoor"', false)
            ->assertSee('value="outdoor"', false);

        $this->actingAs($this->venueAdmin)
            ->post(route('admin.courts.store', $this->venue), [
                'court_number' => 3,
                'name' => 'Sân QS02 mới',
                'environment' => 'indoor',
                'surface_type' => 'Thảm PVC xanh',
            ])
            ->assertSessionHas('success');

        $court = Court::query()->where('venue_id', $this->venue->id)->where('court_number', 3)->firstOrFail();
        $this->assertDatabaseHas('courts', [
            'id' => $court->id,
            'name' => 'Sân QS02 mới',
            'environment' => 'indoor',
            'surface_type' => 'Thảm PVC xanh',
            'is_active' => true,
        ]);

        $this->actingAs($this->venueAdmin)
            ->put(route('admin.courts.update', $court), [
                'court_number' => 4,
                'name' => 'Sân QS02 đã sửa',
                'environment' => 'outdoor',
                'surface_type' => 'Thảm acrylic',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('courts', [
            'id' => $court->id,
            'court_number' => 4,
            'name' => 'Sân QS02 đã sửa',
            'environment' => 'outdoor',
            'surface_type' => 'Thảm acrylic',
        ]);

        $this->actingAs($this->venueAdmin)
            ->post(route('admin.courts.store', $this->venue), [
                'court_number' => 4,
                'name' => 'Sân trùng số',
                'environment' => 'indoor',
                'surface_type' => 'Thảm khác',
            ])
            ->assertSessionHasErrors('court_number');
        $this->assertDatabaseCount('courts', 1);
    }

    public function test_qs02_venue_admin_can_deactivate_and_reactivate_a_court(): void
    {
        $court = Court::create([
            'venue_id' => $this->venue->id,
            'court_number' => 5,
            'name' => 'Sân bật tắt QS02',
            'environment' => 'indoor',
            'surface_type' => 'Thảm PVC',
            'is_active' => true,
        ]);

        $this->actingAs($this->venueAdmin)
            ->post(route('admin.courts.toggle', $court), ['reason' => 'Bảo trì thử nghiệm'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('courts', ['id' => $court->id, 'is_active' => false]);
        $this->assertDatabaseHas('venue_operation_plans', [
            'court_id' => $court->id,
            'action' => 'deactivate',
            'status' => 'executed',
        ]);

        $this->actingAs($this->venueAdmin)
            ->post(route('admin.courts.toggle', $court))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('courts', ['id' => $court->id, 'is_active' => true]);
        $this->assertDatabaseHas('venue_operation_plans', [
            'court_id' => $court->id,
            'action' => 'deactivate',
            'status' => 'executed',
        ]);
    }

    public function test_qs02_venue_admin_cannot_change_a_court_in_another_venue(): void
    {
        $court = Court::create([
            'venue_id' => $this->otherVenue->id,
            'court_number' => 6,
            'name' => 'Sân thuộc cụm khác',
            'environment' => 'outdoor',
            'surface_type' => 'Thảm gốc',
            'is_active' => true,
        ]);

        $this->actingAs($this->venueAdmin)
            ->put(route('admin.courts.update', $court), [
                'court_number' => 6,
                'name' => 'Không được sửa',
                'environment' => 'indoor',
                'surface_type' => 'Không được đổi',
            ])
            ->assertForbidden();
        $this->actingAs($this->venueAdmin)
            ->post(route('admin.courts.toggle', $court), ['reason' => 'Không được ngừng'])
            ->assertForbidden();
        $this->actingAs($this->venueAdmin)
            ->delete(route('admin.courts.destroy', $court), [
                'effective_at' => now()->addMinute()->format('Y-m-d\\TH:i'),
                'reason' => 'Không được xóa',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('courts', [
            'id' => $court->id,
            'name' => 'Sân thuộc cụm khác',
            'environment' => 'outdoor',
            'surface_type' => 'Thảm gốc',
            'is_active' => true,
        ]);
    }

    public function test_qs03_warns_when_maintenance_overlaps_an_active_booking(): void
    {
        $court = Court::create([
            'venue_id' => $this->venue->id,
            'court_number' => 1,
            'name' => 'Sân cần bảo trì',
            'is_active' => true,
        ]);
        $date = now()->addDays(2);
        $booking = $this->createConfirmedBooking($court, $date->toDateString(), '10:00:00', '11:00:00');
        $this->actingAs($this->venueAdmin)
            ->post(route('admin.courts.maintenance.store', $court), [
                'title' => 'Sửa đèn',
                'reason' => 'Thay bóng đèn',
                'start_datetime' => $date->toDateString().'T10:30',
                'end_datetime' => $date->toDateString().'T12:00',
            ])
            ->assertSessionHas('warning', fn ($warning): bool => is_string($warning) && str_contains($warning, $booking->booking_code));

        $this->assertDatabaseHas('court_maintenance', ['court_id' => $court->id, 'status' => 'scheduled']);
    }

    private function createConfirmedBooking(Court $court, string $date, string $start, string $end): Booking
    {
        $booking = Booking::create([
            'booking_code' => 'TEST-'.Str::upper(Str::random(8)),
            'user_id' => $this->customer->id,
            'venue_id' => $court->venue_id,
            'booking_date' => $date,
            'total_amount' => 100000,
            'discount_amount' => 0,
            'final_amount' => 100000,
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'check_in_token' => Str::uuid()->toString(),
        ]);
        $booking->items()->create([
            'court_id' => $court->id,
            'start_time' => $start,
            'end_time' => $end,
            'duration_minutes' => 60,
            'hourly_rate' => 100000,
            'amount' => 100000,
        ]);

        return $booking;
    }

    private function createVenue(string $name, string $slug): Venue
    {
        return Venue::create([
            'owner_id' => $this->superAdmin->id,
            'name' => $name,
            'slug' => $slug,
            'address' => '1 Nguyễn Trãi',
            'district' => 'Thanh Xuân',
            'city' => 'Hà Nội',
            'phone' => '0901000001',
            'opening_time' => '06:00:00',
            'closing_time' => '23:00:00',
            'is_active' => true,
        ]);
    }

    private function createComplaint(): VenueComplaint
    {
        return VenueComplaint::create([
            'user_id' => $this->customer->id,
            'venue_id' => $this->venue->id,
            'category' => 'facility',
            'subject' => 'Đèn sân bị chói',
            'message' => 'Đèn sân số 2 bị chói và ảnh hưởng đến trận đấu.',
            'status' => 'open',
        ]);
    }

    private function validVenuePayload(string $name): array
    {
        return [
            'name' => $name,
            'address' => '1 Nguyễn Trãi',
            'district' => 'Thanh Xuân',
            'city' => 'Hà Nội',
            'phone' => '0901000001',
            'email' => 'venue@gosport.vn',
            'description' => 'Mô tả cụm sân.',
            'house_rules' => 'Giữ vệ sinh chung.',
            'opening_time' => '06:00',
            'closing_time' => '23:00',
            'amenity_ids' => [$this->wifi->id],
        ];
    }
}
