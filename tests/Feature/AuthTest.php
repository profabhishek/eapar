<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Notifications\LoginOtpNotification;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    private function codeFor($user): string
    {
        $code = null;
        Notification::assertSentTo($user, LoginOtpNotification::class, function ($n) use (&$code) {
            $code = $n->code;

            return true;
        });

        return $code;
    }

    public function test_login_needs_password_and_emailed_code(): void
    {
        $this->post(route('login'), ['login' => 'E1', 'password' => 'Secret#Pass1234'])->assertRedirect(route('otp.show'));
        $this->assertGuest();
        $code = $this->codeFor($this->emp);

        $this->post(route('otp.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post(route('otp.verify'), ['code' => $code])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->emp);
        $this->assertTrue(AuditLog::where('action', 'auth.login')->where('user_id', $this->emp->id)->exists());
    }

    public function test_code_cannot_be_reused_or_guessed_forever(): void
    {
        $this->post(route('login'), ['login' => 'e1@example.gov.in', 'password' => 'Secret#Pass1234']);
        $code = $this->codeFor($this->emp);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('otp.verify'), ['code' => '111111']);
        }
        $this->post(route('otp.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_wrong_password_and_inactive_user_get_same_message(): void
    {
        $this->post(route('login'), ['login' => 'E1', 'password' => 'wrong'])->assertSessionHasErrors(['login' => 'These credentials do not match an active account.']);
        $this->emp->update(['is_active' => false]);
        $this->post(route('login'), ['login' => 'E1', 'password' => 'Secret#Pass1234'])->assertSessionHasErrors(['login' => 'These credentials do not match an active account.']);
        $this->post(route('login'), ['login' => 'NOBODY', 'password' => 'x'])->assertSessionHasErrors(['login' => 'These credentials do not match an active account.']);
    }

    public function test_brute_force_is_locked_out(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['login' => 'E1', 'password' => 'wrong']);
        }
        $this->post(route('login'), ['login' => 'E1', 'password' => 'Secret#Pass1234'])->assertSessionHasErrors('login');
        $this->assertTrue(AuditLog::where('action', 'auth.locked')->exists());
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
