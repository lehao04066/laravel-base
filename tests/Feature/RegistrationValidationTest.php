<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\RegistrationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationValidationTest extends TestCase
{
    use RefreshDatabase;

    private function registration(): array
    {
        return [
            'name' => 'Khách thử',
            'email' => 'customer@example.com',
            'phone' => '0912345678',
            'password' => 'GoSport123',
            'password_confirmation' => 'GoSport123',
        ];
    }

    public function test_duplicate_email_and_phone_are_rejected(): void
    {
        Notification::fake();
        User::create($this->registration() + ['role' => 'client']);
        $this->post(route('register'), $this->registration())
            ->assertSessionHasErrors(['email', 'phone']);
        Notification::assertNothingSent();
    }

    public function test_password_requires_length_letters_numbers_and_confirmation(): void
    {
        Notification::fake();
        foreach (['abc', 'abcdefgh', '12345678'] as $password) {
            $this->post(route('register'), array_merge($this->registration(), [
                'password' => $password, 'password_confirmation' => $password,
            ]))->assertSessionHasErrors('password');
        }
        $this->post(route('register'), array_merge($this->registration(), [
            'password_confirmation' => 'Different123',
        ]))->assertSessionHasErrors('password');
        Notification::assertNothingSent();
    }

    public function test_otp_is_required_and_consumed_after_verification(): void
    {
        Notification::fake();
        $this->post(route('register'), $this->registration())->assertRedirect(route('register.challenge'));
        $this->get(route('register.challenge'))->assertOk();
        $this->assertDatabaseMissing('users', ['email' => 'customer@example.com']);
        $code = Notification::sent(new AnonymousNotifiable, RegistrationCode::class)->sole()->code;
        $this->post(route('register.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('register.verify'), ['code' => $code])->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'customer@example.com']);
        $this->assertNull(session('registration'));
    }

    public function test_expired_otp_cannot_create_an_account(): void
    {
        Notification::fake();
        $this->post(route('register'), $this->registration());
        $code = Notification::sent(new AnonymousNotifiable, RegistrationCode::class)->sole()->code;
        $this->travel(11)->minutes();
        $this->post(route('register.verify'), ['code' => $code])->assertRedirect(route('register'));
        $this->assertDatabaseMissing('users', ['email' => 'customer@example.com']);
    }
}
