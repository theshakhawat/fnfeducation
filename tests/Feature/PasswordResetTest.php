<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Notifications\ResetAdminPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const SENT_MESSAGE = 'If an active account uses this email address, a password reset link is on its way.';

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->withoutDefer();
        Setting::saveMail(['mail_mailer' => 'smtp', 'mail_host' => 'smtp.example.com']);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function resetData(User $admin, array $overrides = []): array
    {
        return [
            'token' => Password::createToken($admin),
            'email' => $admin->email,
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
            ...$overrides,
        ];
    }

    public function test_forgot_password_page_renders(): void
    {
        $this->get('/forgot-password')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));
    }

    public function test_emailed_link_opens_the_reset_page_and_ignores_a_forged_host(): void
    {
        config(['app.url' => 'https://fnf.example']);
        $admin = User::factory()->create(['email' => 'admin@example.com']);

        $this->post('http://evil.example/forgot-password', ['email' => ' Admin@Example.com '])
            ->assertSessionHas('success', self::SENT_MESSAGE);

        Notification::assertSentTo($admin, ResetAdminPassword::class, function (ResetAdminPassword $notification) use ($admin): bool {
            $url = $notification->toMail($admin)->actionUrl;
            $this->assertStringStartsWith('https://fnf.example/reset-password/', $url);

            $this->get(str_replace('https://fnf.example', '', $url))->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('token', $notification->token)
                ->where('email', 'admin@example.com'));

            return true;
        });
    }

    public function test_unknown_and_inactive_accounts_get_the_same_answer_but_no_email(): void
    {
        $inactive = User::factory()->inactive()->create();

        foreach (['nobody@example.com', $inactive->email] as $email) {
            $this->post('/forgot-password', ['email' => $email])
                ->assertSessionHasNoErrors()
                ->assertSessionHas('success', self::SENT_MESSAGE);
        }

        Notification::assertNothingSent();
    }

    public function test_a_second_request_within_a_minute_sends_no_second_email(): void
    {
        $admin = User::factory()->create();

        $this->post('/forgot-password', ['email' => $admin->email]);
        $this->post('/forgot-password', ['email' => $admin->email])->assertSessionHas('success', self::SENT_MESSAGE);

        Notification::assertSentToTimes($admin, ResetAdminPassword::class, 1);
    }

    public function test_an_error_is_shown_when_mail_is_not_set_up(): void
    {
        Setting::saveMail(['mail_host' => '']);
        $admin = User::factory()->create();

        $this->post('/forgot-password', ['email' => $admin->email])->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_requests_are_rate_limited_separately_from_login(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong']);
        }

        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertRedirect();
        }

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertTooManyRequests();
    }

    public function test_admin_can_choose_a_new_password_only_once_per_link(): void
    {
        $admin = User::factory()->create();
        $data = $this->resetData($admin);

        $this->post('/reset-password', $data)->assertRedirect(route('login'))->assertSessionHas('success');
        $this->assertTrue(Hash::check('new-password-1', $admin->refresh()->password));

        $this->post('/reset-password', [...$data, 'password' => 'other-password-2', 'password_confirmation' => 'other-password-2'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('new-password-1', $admin->refresh()->password));
    }

    public function test_reset_ends_only_that_admins_sessions(): void
    {
        [$admin, $other] = User::factory()->count(2)->create();

        foreach ([$admin, $other] as $user) {
            DB::table('sessions')->insert(['id' => "session-{$user->id}", 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        }
        $rememberToken = $admin->remember_token;
        config(['session.driver' => 'database']);

        $this->post('/reset-password', $this->resetData($admin))->assertRedirect(route('login'));

        $this->assertDatabaseMissing('sessions', ['id' => "session-{$admin->id}"]);
        $this->assertDatabaseHas('sessions', ['id' => "session-{$other->id}"]);
        $this->assertNotSame($rememberToken, $admin->refresh()->remember_token);
    }

    public function test_wrong_expired_and_inactive_links_are_rejected(): void
    {
        $admin = User::factory()->create();
        $inactive = User::factory()->inactive()->create();

        $this->post('/reset-password', $this->resetData($admin, ['token' => 'wrong']))->assertSessionHasErrors('email');
        $this->post('/reset-password', $this->resetData($inactive))->assertSessionHasErrors('email');

        $data = $this->resetData($admin);
        $this->travel(61)->minutes();
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $admin->refresh()->password));
        $this->assertTrue(Hash::check('password', $inactive->refresh()->password));
    }

    public function test_new_password_must_be_confirmed_and_long_enough(): void
    {
        $admin = User::factory()->create();

        $this->post('/reset-password', $this->resetData($admin, ['password_confirmation' => 'different']))->assertSessionHasErrors('password');
        $this->post('/reset-password', $this->resetData($admin, ['password' => 'short', 'password_confirmation' => 'short']))->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $admin->refresh()->password));
    }

    public function test_reset_link_is_never_sent_to_google_analytics(): void
    {
        Setting::saveMany(['google_analytics_id' => 'G-TEST123']);
        $this->app['env'] = 'production';

        $this->get('/login')->assertSee('googletagmanager.com', false);
        $this->get('/reset-password/some-token?email=admin@example.com')->assertOk()->assertDontSee('googletagmanager.com', false);
    }
}
