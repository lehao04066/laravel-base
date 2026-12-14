<?php

namespace Tests\Feature;

use App\Models\MatchPost;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Kh23Kh24FeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $client;

    private User $secondClient;

    private User $thirdClient;

    private Venue $venue;

    private Venue $otherVenue;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->client = User::factory()->create(['role' => 'client', 'is_active' => true]);
        $this->secondClient = User::factory()->create(['role' => 'client', 'is_active' => true]);
        $this->thirdClient = User::factory()->create(['role' => 'client', 'is_active' => true]);

        $this->venue = $this->createVenue('Sân yêu thích', 'san-yeu-thich');
        $this->otherVenue = $this->createVenue('Sân khác', 'san-khac');
    }

    public function test_kh23_guest_cannot_change_favorites(): void
    {
        $this->post(route('venues.favorite.store', $this->venue))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('favorite_venues', 0);
    }

    public function test_kh23_customer_can_add_list_and_remove_favorite_venue(): void
    {
        $this->actingAs($this->client)
            ->post(route('venues.favorite.store', $this->venue))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('favorite_venues', [
            'user_id' => $this->client->id,
            'venue_id' => $this->venue->id,
        ]);

        $this->actingAs($this->client)
            ->post(route('venues.favorite.store', $this->venue))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('favorite_venues', 1);

        $this->actingAs($this->client)
            ->get(route('explore', ['favorites' => 1]))
            ->assertOk()
            ->assertSee($this->venue->name)
            ->assertDontSee($this->otherVenue->name);

        $this->actingAs($this->client)
            ->get(route('venues.show', $this->venue->slug))
            ->assertOk()
            ->assertSee('Bỏ khỏi sân yêu thích');

        $this->actingAs($this->client)
            ->delete(route('venues.favorite.destroy', $this->venue))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('favorite_venues', [
            'user_id' => $this->client->id,
            'venue_id' => $this->venue->id,
        ]);
    }

    public function test_kh24_server_rejects_player_limits_outside_supported_range(): void
    {
        $payload = $this->validMatchPayload();

        $this->actingAs($this->client)
            ->post(route('matchmaking.store'), array_merge($payload, ['players_needed' => 1]))
            ->assertSessionHasErrors('players_needed');

        $this->actingAs($this->client)
            ->post(route('matchmaking.store'), array_merge($payload, ['players_needed' => 21]))
            ->assertSessionHasErrors('players_needed');

        $this->assertDatabaseCount('match_posts', 0);
    }

    public function test_kh24_participants_never_exceed_available_seats(): void
    {
        $post = MatchPost::create(array_merge($this->validMatchPayload(), [
            'user_id' => $this->client->id,
            'players_needed' => 2,
            'players_joined' => 1,
            'fee_per_player' => 100000,
            'status' => 'open',
        ]));
        $post->participants()->create([
            'user_id' => $this->client->id,
            'status' => 'joined',
            'deposit_status' => 'unpaid',
            'amount_due' => 100000,
        ]);

        $this->actingAs($this->secondClient)
            ->post(route('matchmaking.join', $post))
            ->assertSessionHas('success');

        $post->refresh();
        $this->assertSame(2, (int) $post->players_joined);
        $this->assertSame('full', $post->status);
        $this->assertSame(2, $post->participants()->where('status', 'joined')->count());

        $this->actingAs($this->thirdClient)
            ->post(route('matchmaking.join', $post))
            ->assertSessionHas('error');

        $post->refresh();
        $this->assertSame(2, (int) $post->players_joined);
        $this->assertSame(2, $post->participants()->where('status', 'joined')->count());
        $this->assertDatabaseMissing('match_participants', [
            'match_post_id' => $post->id,
            'user_id' => $this->thirdClient->id,
        ]);
    }

    private function createVenue(string $name, string $slug): Venue
    {
        return Venue::create([
            'owner_id' => $this->owner->id,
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

    private function validMatchPayload(): array
    {
        return [
            'venue_id' => $this->venue->id,
            'title' => 'Tìm bạn đánh cầu lông',
            'match_type' => 'doubles',
            'play_datetime' => Carbon::tomorrow()->setTime(19, 0),
            'duration_hours' => 2,
            'target_level' => 'all',
            'players_needed' => 4,
            'total_cost' => 200000,
            'description' => 'Kèo giao lưu buổi tối.',
        ];
    }
}
