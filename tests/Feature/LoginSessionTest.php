<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_limit_applies_to_email_and_phone_then_expires(): void
    {
        config(['auth.login_lockout.max_attempts' => 2, 'auth.login_lockout.decay_seconds' => 60]);
        $user = User::factory()->create(['phone' => '0900011223', 'password' => 'TestPassword123']);
        $login = fn ($identity, $password) => $this->post(route('login'), ['email' => $identity, 'password' => $password]);
        $login($user->email, 'incorrect')->assertSessionHasErrors('email');
        $this->assertStringContainsString('Mật khẩu không đúng', session('errors')->first('email'));
        $login($user->phone, 'incorrect')->assertSessionHasErrors('email');
        $login($user->email, 'TestPassword123')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $login($user->phone, 'TestPassword123')->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_idle_timeout_is_measured_from_last_authenticated_request(): void
    {
        config(['session.lifetime' => 5]);
        $user = User::factory()->create(['password' => 'TestPassword123']);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'TestPassword123']);
        $this->travel(4)->minutes();
        $this->get(route('inbox'))->assertOk();
        $this->travel(4)->minutes();
        $this->get(route('inbox'))->assertOk();
        $this->travel(5)->minutes();
        $this->get(route('inbox'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
