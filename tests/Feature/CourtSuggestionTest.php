<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\CourtType;
use App\Models\OperatingHour;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourtSuggestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggestions_prioritize_same_time_and_exclude_unavailable_or_distant_courts(): void
    {
        $type = CourtType::create(['name' => 'Tiêu chuẩn']);
        $otherType = CourtType::create(['name' => 'VIP']);
        $venue = $this->venue('goc', 21.03, 105.80);
        $near = $this->venue('gan', 21.04, 105.81);
        $far = $this->venue('xa', 21.5, 106.2);
        $source = $this->court($venue, $type, 1);
        $same = $this->court($venue, $type, 2);
        $nearCourt = $this->court($near, $type, 1);
        $farCourt = $this->court($far, $type, 1);
        $wrongType = $this->court($near, $otherType, 2);
        $customer = User::factory()->create(['role' => 'client']);
        $date = now()->addDay()->toDateString();
        app(BookingService::class)->createBooking($customer, $venue, $date, [
            ['court_id' => $source->id, 'start_time' => '10:00', 'end_time' => '11:00'],
        ], paymentMethod: 'pay_at_venue');

        $response = $this->getJson(route('api.courts.suggestions', ['id' => $source->id, 'date' => $date, 'start' => '10:00:00']))
            ->assertOk()->assertJsonPath('suggestions.0.court_name', $same->name)
            ->assertJsonPath('suggestions.0.start_time', '10:00:00');
        $options = collect($response->json('suggestions'));
        $this->assertTrue($options->contains(fn ($o) => str_contains($o['url'], 'suggest_court='.$nearCourt->id) && $o['start_time'] === '10:00:00'));
        $this->assertFalse($options->contains(fn ($o) => str_contains($o['url'], 'suggest_court='.$farCourt->id)));
        $this->assertFalse($options->contains(fn ($o) => str_contains($o['url'], 'suggest_court='.$wrongType->id)));
        $this->assertFalse($options->contains(fn ($o) => str_contains($o['url'], 'suggest_court='.$source->id) && $o['start_time'] === '10:00:00'));
        $this->assertStringEndsWith('#court-'.$same->id, $options->first()['url']);
        $this->get($options->first()['url'])->assertOk()
            ->assertSee('id="court-'.$same->id.'"', false)
            ->assertSee('Đã chọn '.$same->name)
            ->assertViewHas('initialSelection', fn ($slots) => count($slots) === 1 && $slots[0]['court_id'] === $same->id);
    }

    public function test_invalid_requests_are_rejected(): void
    {
        $this->getJson(route('api.courts.suggestions', ['id' => 1, 'date' => '2020-01-01', 'start' => 'bad']))
            ->assertUnprocessable()->assertJsonValidationErrors(['date', 'start']);
    }

    private function venue(string $slug, float $lat, float $lon): Venue
    {
        $venue = Venue::create([
            'name' => 'Cụm '.$slug, 'slug' => $slug, 'address' => 'Hà Nội',
            'district' => 'Cầu Giấy', 'city' => 'Hà Nội', 'phone' => '02438886666',
            'latitude' => $lat, 'longitude' => $lon, 'is_active' => true,
            'slot_duration_minutes' => 60, 'minimum_booking_minutes' => 60,
        ]);
        for ($day = 0; $day < 7; $day++) {
            OperatingHour::create(['venue_id' => $venue->id, 'day_of_week' => $day,
                'open_time' => '06:00:00', 'close_time' => '23:00:00', 'is_closed' => false]);
        }

        return $venue;
    }

    private function court(Venue $venue, CourtType $type, int $number): Court
    {
        return Court::create(['venue_id' => $venue->id, 'court_type_id' => $type->id,
            'court_number' => $number, 'name' => $venue->slug.' sân '.$number, 'is_active' => true]);
    }
}
