<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_link_expires_and_can_only_change_password_once(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $requestLink = function () use ($user) {
            $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');
            $notification = Notification::sent($user, ResetPassword::class)->last();
            $this->get($notification->toMail($user)->actionUrl)->assertOk()->assertSee($notification->token);

            return ['email' => $user->email, 'token' => $notification->token, 'password' => 'NewPass123!', 'password_confirmation' => 'NewPass123!'];
        };
        $expired = $requestLink();
        $this->travel(61)->minutes();
        $this->post(route('password.update'), $expired)->assertSessionHasErrors('email');
        $fresh = $requestLink();
        $this->post(route('password.update'), $fresh)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NewPass123!', $user->fresh()->password));
        $this->post(route('password.update'), $fresh)->assertSessionHasErrors('email');
    }
}
