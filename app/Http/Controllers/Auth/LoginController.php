<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginOtp;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use App\Services\Captcha;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login: employee code (or email) + password + image CAPTCHA.
 *
 * When LOGIN_OTP=true in .env, a 6-digit code is also emailed and the user is logged in only after
 * OtpController verifies it. With LOGIN_OTP=false (current default) the user is logged in straight away.
 */
class LoginController extends Controller
{
    public const OTP_MINUTES = 10;

    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'max:200'],
            'captcha' => ['required', 'string', 'max:10'],
        ], [], ['login' => 'employee code or email', 'captcha' => 'security code']);

        // The CAPTCHA is checked first and is single-use: right or wrong, the next try needs a new image.
        if (! Captcha::check($data['captcha'])) {
            throw ValidationException::withMessages(['captcha' => 'The security code did not match. Please type the characters in the new image.']);
        }

        $key = 'login:'.Str::lower($data['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            Audit::log('auth.locked', 'Login blocked after repeated failures for "'.Str::limit($data['login'], 60).'"');
            throw ValidationException::withMessages(['login' => "Too many attempts. Try again in {$seconds} seconds."]);
        }

        $user = User::where('employee_code', $data['login'])->orWhere('email', Str::lower($data['login']))->first();

        // Same message for every failure so the form does not reveal which accounts exist.
        if (! $user || ! $user->is_active || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 15 * 60);
            Audit::log('auth.failed', 'Failed login for "'.Str::limit($data['login'], 60).'"', null, [], $user?->id);
            throw ValidationException::withMessages(['login' => 'These credentials do not match an active account.']);
        }

        RateLimiter::clear($key);

        if (config('app.login_otp')) {
            $this->issueOtp($user);
            $request->session()->regenerate();
            $request->session()->put('otp_user_id', $user->id);
            $request->session()->put('otp_started_at', now()->timestamp);

            return redirect()->route('otp.show');
        }

        self::completeLogin($request, $user);

        return redirect()->intended(route('dashboard'));
    }

    /** Final step of every successful login. */
    public static function completeLogin(Request $request, User $user): void
    {
        Auth::login($user);
        $request->session()->regenerate(); // new session id: prevents session fixation
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        Audit::log('auth.login', 'Logged in');
    }

    public static function issueOtp(User $user): void
    {
        LoginOtp::where('user_id', $user->id)->whereNull('consumed_at')->update(['consumed_at' => now()]);
        $code = (string) random_int(100000, 999999);
        LoginOtp::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::OTP_MINUTES),
        ]);
        try {
            $user->notify(new LoginOtpNotification($code, self::OTP_MINUTES));
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['login' => 'The login code could not be emailed just now. Please try again in a few minutes or contact the Admin Section.']);
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        Audit::log('auth.logout', 'Logged out');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been logged out.');
    }
}
