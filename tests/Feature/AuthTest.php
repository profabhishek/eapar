<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Notifications\LoginOtpNotification;
use App\Notifications\SetPasswordNotification;
use App\Services\Captcha;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    /** Post the login form with a known CAPTCHA answer placed in the session. */
    private function login(string $login, string $password, string $captcha = 'ABCDE', string $answer = 'abcde')
    {
        return $this->withSession(['captcha' => Captcha::payloadFor($captcha)])
            ->post(route('login'), ['login' => $login, 'password' => $password, 'captcha' => $answer]);
    }

    public function test_login_with_password_and_captcha(): void
    {
        $this->login('E1', 'Secret#Pass1234')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->emp);
        Notification::assertNothingSent();
        $this->assertTrue(AuditLog::where('action', 'auth.login')->where('user_id', $this->emp->id)->exists());
    }

    public function test_wrong_or_missing_captcha_blocks_login(): void
    {
        $this->login('E1', 'Secret#Pass1234', 'ABCDE', 'XYZ12')->assertSessionHasErrors('captcha');
        $this->assertGuest();
        $this->post(route('login'), ['login' => 'E1', 'password' => 'Secret#Pass1234', 'captcha' => 'ABCDE'])->assertSessionHasErrors('captcha'); // no image loaded
        $this->assertGuest();
    }

    public function test_captcha_is_single_use_and_expires(): void
    {
        $this->assertTrue(Captcha::check('x') === false);
        session(['captcha' => Captcha::payloadFor('ABCDE')]);
        $this->assertTrue(Captcha::check(' abcde '));
        $this->assertFalse(Captcha::check('ABCDE')); // already used
        session(['captcha' => Captcha::payloadFor('ABCDE')]);
        $this->travel(6)->minutes();
        $this->assertFalse(Captcha::check('ABCDE'));
    }

    public function test_captcha_image_is_served(): void
    {
        $r = $this->get(route('captcha'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $r->getContent());
        $this->assertIsArray(session('captcha'));
        $this->assertArrayNotHasKey('code', session('captcha')); // answer itself never stored
    }

    public function test_email_code_step_when_switched_on(): void
    {
        config(['app.login_otp' => true]);
        $this->login('E1', 'Secret#Pass1234')->assertRedirect(route('otp.show'));
        $this->assertGuest();
        $code = null;
        Notification::assertSentTo($this->emp, LoginOtpNotification::class, function ($n) use (&$code) {
            $code = $n->code;

            return true;
        });
        $this->post(route('otp.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('otp.verify'), ['code' => $code])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->emp);
    }

    public function test_code_page_is_unused_when_switched_off(): void
    {
        $this->get(route('otp.show'))->assertRedirect(route('login'));
    }

    public function test_wrong_password_and_inactive_user_get_same_message(): void
    {
        $msg = ['login' => 'These credentials do not match an active account.'];
        $this->login('E1', 'wrong')->assertSessionHasErrors($msg);
        $this->emp->update(['is_active' => false]);
        $this->login('E1', 'Secret#Pass1234')->assertSessionHasErrors($msg);
        $this->login('NOBODY', 'x')->assertSessionHasErrors($msg);
        $this->assertGuest();
    }

    public function test_brute_force_is_locked_out(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->login('E1', 'wrong');
        }
        $this->login('E1', 'Secret#Pass1234')->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertTrue(AuditLog::where('action', 'auth.locked')->exists());
    }

    public function test_forgot_password_needs_captcha(): void
    {
        $this->post(route('password.email'), ['email' => 'e1@example.gov.in', 'captcha' => 'AAAAA'])->assertSessionHasErrors('captcha');
        $this->withSession(['captcha' => Captcha::payloadFor('ABCDE')])
            ->post(route('password.email'), ['email' => 'e1@example.gov.in', 'captcha' => 'ABCDE'])->assertSessionHasNoErrors();
        Notification::assertSentTo($this->emp, SetPasswordNotification::class);
    }

    public function test_deactivated_user_is_logged_out(): void
    {
        $this->actingAs($this->emp)->get(route('dashboard'))->assertOk();
        $this->emp->update(['is_active' => false]);
        $this->actingAs($this->emp->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_security_headers_present(): void
    {
        $r = $this->actingAs($this->emp)->get(route('dashboard'));
        $this->assertStringContainsString("script-src 'self'", $r->headers->get('Content-Security-Policy'));
        $this->assertSame('DENY', $r->headers->get('X-Frame-Options'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
    }

    public function test_weak_password_rejected_on_change(): void
    {
        $this->actingAs($this->emp)->put(route('password.change'), [
            'current_password' => 'Secret#Pass1234', 'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');
        $this->actingAs($this->emp)->put(route('password.change'), [
            'current_password' => 'Secret#Pass1234', 'password' => 'N3w#Strong-Pass', 'password_confirmation' => 'N3w#Strong-Pass',
        ])->assertSessionHasNoErrors();
    }
}
