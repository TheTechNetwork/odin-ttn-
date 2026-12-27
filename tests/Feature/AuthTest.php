<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/websites')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Sign In')->assertSee('Register');
    }

    public function test_a_user_can_sign_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->get('/login')->assertRedirect('/');

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_a_team_can_register(): void
    {
        $this->get('/register')->assertOk()->assertSee('Team Name');

        $this->post('/register', [
            'name' => 'Valhalla',
            'email' => 'team@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ])->assertRedirect('/');

        $this->assertTrue(Hash::check('a-long-password', User::firstWhere('email', 'team@example.com')->password));
    }

    public function test_a_forgotten_password_can_be_reset(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->get('/password/reset')->assertOk();
        $this->post('/password/email', ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, function (ResetPassword $notification) use ($user) {
            $this->get('/password/reset/'.$notification->token)->assertOk();
            $this->post('/password/reset', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'another-password',
                'password_confirmation' => 'another-password',
            ])->assertRedirect('/');

            return true;
        });

        $this->assertTrue(Hash::check('another-password', $user->fresh()->password));
    }

    public function test_the_account_can_be_edited_without_touching_the_password(): void
    {
        $user = User::factory()->create();
        $password = $user->password;

        $this->actingAs($user)->get('/edit-account')->assertOk()->assertSee($user->email);

        $this->put('/edit-account', ['name' => 'Asgard', 'email' => $user->email, 'new_password' => ''])
            ->assertSessionHas('flash', 'Profile updated');

        $this->assertSame('Asgard', $user->fresh()->name);
        $this->assertSame($password, $user->fresh()->password);

        $this->put('/edit-account', ['name' => 'Asgard', 'email' => $user->email, 'new_password' => 'a-new-password']);

        $this->assertTrue(Hash::check('a-new-password', $user->fresh()->password));
    }

    public function test_an_email_address_can_only_be_used_once(): void
    {
        $other = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put('/edit-account', ['name' => 'Asgard', 'email' => $other->email])
            ->assertSessionHasErrors('email');
    }

    public function test_visitors_are_sent_to_the_configured_domain(): void
    {
        config(['app.enforce_domain' => true, 'app.url' => 'https://odin.example']);

        $this->get('http://localhost/login?a=1')->assertRedirect('https://odin.example/login?a=1');
        $this->get('https://odin.example/login')->assertOk();
    }

    public function test_horizon_needs_a_signed_in_user_and_to_be_enabled(): void
    {
        config(['horizon.enabled' => true]);
        $this->get('/horizon')->assertForbidden();

        $this->actingAs(User::factory()->create())->get('/horizon')->assertOk();

        config(['horizon.enabled' => false]);
        $this->get('/horizon')->assertForbidden();
    }
}
