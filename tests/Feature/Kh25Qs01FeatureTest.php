<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Role;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueComplaint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

        $this->actingAs($this->customer)
            ->get(route('support.index'))
            ->assertOk()
            ->assertSee('Cụm sân đã điều chỉnh lại góc chiếu của đèn.');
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
            'amenity_ids' => [$this->wifi->id],
        ]);

        $response->assertSessionHas('success');
        $this->venue->refresh();

        $this->assertSame('GoSport Cầu Giấy', $this->venue->name);
        $this->assertSame('GoSport Cầu Giấy Mới', $this->venue->pending_changes['name']);
        $this->assertSame('05:30:00', $this->venue->opening_time);
        $this->assertSame('22:30:00', $this->venue->closing_time);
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
