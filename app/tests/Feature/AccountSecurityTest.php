<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminAuth;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\ResetPassword;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PW = 'Old-Passw0rd-123';

    private function admin(string $email = 'a@example.com'): User
    {
        $u = new User(['name' => 'A', 'email' => $email, 'password' => bcrypt(self::PW)]);
        $u->is_admin = true;
        $u->save();

        return $u;
    }

    public function test_totp_matches_rfc6238_vector_and_rejects_replay(): void
    {
        $secret = Totp::base32Encode('12345678901234567890'); // RFC 6238 SHA-1 test secret
        $this->assertSame('287082', Totp::code($secret, intdiv(59, 30)));
        $this->assertSame(1, Totp::verify($secret, '287082', null, 59));
        $this->assertNull(Totp::verify($secret, '287082', 1, 59), 'same step must not be accepted twice');
        $this->assertNull(Totp::verify($secret, '000000', null, 59));
    }

    public function test_profile_changes_need_the_current_password(): void
    {
        $u = $this->admin();
        $this->actingAs($u);

        $this->put('admin/profile', ['name' => 'New', 'email' => 'new@example.com', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSame('a@example.com', $u->fresh()->email);

        $this->put('admin/profile', ['name' => 'New', 'email' => 'new@example.com', 'current_password' => self::PW])->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', $u->fresh()->email);
    }

    public function test_two_step_setup_login_challenge_recovery_and_disable(): void
    {
        $u = $this->admin();
        $this->actingAs($u);

        $this->post('admin/profile/two-factor', ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post('admin/profile/two-factor', ['current_password' => self::PW])->assertRedirect();
        $u->refresh();
        $this->assertFalse($u->hasTwoFactor(), 'not on until a code is confirmed');

        $this->post('admin/profile/two-factor/confirm', ['code' => '000000'])->assertSessionHasErrors('code');
        $step = Totp::step();
        $this->post('admin/profile/two-factor/confirm', ['code' => Totp::code($u->two_factor_secret, $step)])->assertSessionHas('recovery_codes');
        $u->refresh();
        $this->assertTrue($u->hasTwoFactor());
        $this->assertCount(8, $u->two_factor_recovery_codes);

        // Sign out, then password alone is NOT enough.
        $this->post('admin/logout');
        $this->post('admin/login', ['email' => 'a@example.com', 'password' => self::PW])->assertRedirect(route('admin.two-factor.challenge'));
        $this->get('admin')->assertRedirect(route('admin.login'));
        $this->post('admin/two-factor', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->get('admin')->assertRedirect(route('admin.login'));

        // A fresh code completes the sign-in (use the next step: the setup code is already spent).
        $this->post('admin/two-factor', ['code' => Totp::code($u->two_factor_secret, $step + 1)])->assertRedirect(route('admin.dashboard'));
        $this->get('admin')->assertOk();

        // Recovery code works once.
        $this->post('admin/logout');
        $rec = ['ab12-cd34'];
        $u->forceFill(['two_factor_recovery_codes' => [hash('sha256', $rec[0])]])->save();
        $this->post('admin/login', ['email' => 'a@example.com', 'password' => self::PW]);
        $this->post('admin/two-factor', ['code' => $rec[0]])->assertRedirect(route('admin.dashboard'));
        $this->assertCount(0, (array) $u->fresh()->two_factor_recovery_codes);

        // Turning it off needs the password.
        $this->delete('admin/profile/two-factor', ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->delete('admin/profile/two-factor', ['current_password' => self::PW])->assertSessionHasNoErrors();
        $this->assertFalse($u->fresh()->hasTwoFactor());
    }

    public function test_admin_limit_is_three_and_delete_rules_hold(): void
    {
        $me = $this->admin('a@example.com');
        $this->admin('b@example.com');
        $this->actingAs($me);

        $new = ['name' => 'C', 'email' => 'c@example.com', 'password' => 'Another-Passw0rd-77', 'current_password' => self::PW];
        $this->post('admin/users', $new)->assertSessionHasNoErrors();
        $this->assertSame(3, User::where('is_admin', true)->count());
        $this->post('admin/users', ['email' => 'd@example.com'] + $new)->assertSessionHas('error');
        $this->assertSame(3, User::where('is_admin', true)->count());

        $this->delete("admin/users/{$me->id}", ['confirm' => 'DELETE', 'current_password' => self::PW])->assertSessionHas('error');
        $other = User::where('email', 'b@example.com')->first();
        $this->delete("admin/users/{$other->id}", ['confirm' => 'nope', 'current_password' => self::PW])->assertSessionHasErrors('confirm');
        $this->delete("admin/users/{$other->id}", ['confirm' => 'DELETE', 'current_password' => self::PW])->assertSessionHasNoErrors();
        $this->assertSame(2, User::where('is_admin', true)->count());
    }

    public function test_non_admin_cannot_reach_account_pages(): void
    {
        $u = new User(['name' => 'N', 'email' => 'n@example.com', 'password' => bcrypt('x')]);
        $u->save();
        $this->actingAs($u);
        $this->get('admin/profile')->assertForbidden();
        $this->get('admin/users')->assertForbidden();
    }

    public function test_password_reset_is_off_by_default_and_hidden(): void
    {
        $this->admin();
        $this->get('admin/login')->assertOk()->assertDontSee('Forgot password?');
        $this->get('admin/forgot-password')->assertNotFound();
        $this->post('admin/forgot-password', ['email' => 'a@example.com'])->assertNotFound();
        $this->get('admin/reset-password/abc')->assertNotFound();
    }

    public function test_password_reset_works_when_switched_on_and_never_leaks_which_emails_exist(): void
    {
        Notification::fake();
        $u = $this->admin();

        $this->actingAs($u)->post('admin/settings/sign-in', ['password_reset' => '1'])->assertRedirect();
        $this->assertTrue(AdminAuth::resetEnabled());
        $this->post('admin/logout');

        $this->get('admin/login')->assertSee('Forgot password?');
        $a = $this->post('admin/forgot-password', ['email' => 'a@example.com'])->assertSessionHas('status')->getSession()->get('status');
        $b = $this->post('admin/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status')->getSession()->get('status');
        $this->assertSame($a, $b);
        Notification::assertSentTo($u, ResetPassword::class, function ($n) use ($u) {
            $this->post('admin/reset-password', ['token' => $n->token, 'email' => $u->email, 'password' => 'Brand-New-Passw0rd-9', 'password_confirmation' => 'Brand-New-Passw0rd-9'])
                ->assertRedirect(route('admin.login'));

            return true;
        });
        $this->post('admin/login', ['email' => 'a@example.com', 'password' => 'Brand-New-Passw0rd-9'])->assertRedirect(route('admin.dashboard'));

        // and off again: back to Not Found
        $this->post('admin/settings/sign-in', [])->assertRedirect();
        $this->get('admin/forgot-password')->assertNotFound();
    }

    public function test_password_fields_get_the_show_hide_toggle_script(): void
    {
        $this->get('admin/login')->assertOk()->assertSee('js/password-toggle.js', false);
        $this->assertFileExists(public_path('js/password-toggle.js'));

        \App\Support\AdminAuth::setResetEnabled(true);
        $this->get('admin/reset-password/abc')->assertOk()->assertSee('js/password-toggle.js', false);

        $this->actingAs($this->admin());
        $this->get('admin/profile')->assertOk()->assertSee('js/password-toggle.js', false);
    }

    public function test_sign_out_goes_to_login_with_a_message(): void
    {
        $this->actingAs($this->admin());
        $this->post('admin/logout')->assertRedirect(route('admin.login'));
        $this->get('admin/login')->assertSee('You have been signed out.');
    }

    public function test_hero_side_card_has_its_own_switch_and_footer_items_toggle(): void
    {
        $this->actingAs($this->admin());
        $this->get('/')->assertDontSee('site-hero__card', false);

        $this->post('admin/home-content/hero', ['slot' => [
            'hero_card_show' => ['value' => '1'],
            'hero_card_title' => ['value' => 'CARD TITLE XYZ'],
            'hero_card_text' => ['value' => 'card text body'],
        ]])->assertRedirect();
        $this->get('/')->assertSee('CARD TITLE XYZ')->assertSee('has-side', false);

        // off: the card goes, the rest of the hero stays
        $this->post('admin/home-content/hero', ['slot' => ['hero_card_show' => ['value' => '0']]]);
        $this->get('/')->assertDontSee('CARD TITLE XYZ')->assertSee('id="hero"', false);

        $this->post('admin/home-content/footer', ['slot' => [
            'footer_show_name' => ['value' => '1'], 'footer_show_tagline' => ['value' => '1'], 'footer_show_credit' => ['value' => '1'], 'footer_show_links' => ['value' => '1'],
            'footer_tagline' => ['value' => 'TAGLINE-ABC'],
            'footer_credit' => ['value' => 'CREDIT-ABC'],
            'footer_links' => ['rows' => [['heading' => 'LinkABC', 'details' => 'https://x.example.com', 'active' => '1']]],
        ]]);
        $this->get('/')->assertSee('TAGLINE-ABC')->assertSee('CREDIT-ABC')->assertSee('LinkABC');

        $this->post('admin/home-content/footer', ['slot' => [
            'footer_show_tagline' => ['value' => '0'], 'footer_show_credit' => ['value' => '0'], 'footer_show_links' => ['value' => '0'],
        ]]);
        $this->get('/')->assertDontSee('TAGLINE-ABC')->assertDontSee('CREDIT-ABC')->assertDontSee('LinkABC');
    }
}
