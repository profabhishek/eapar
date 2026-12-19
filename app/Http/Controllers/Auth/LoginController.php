<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginOtp;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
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
 * Step 1 of login: employee code (or email) + password. On success a 6-digit code is emailed;
 * the user is logged in only after OtpController verifies it.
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
        ], [], ['login' => 'employee code or email']);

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
        $this->issueOtp($user);
        $request->session()->regenerate();
        $request->session()->put('otp_user_id', $user->id);
        $request->session()->put('otp_started_at', now()->timestamp);

        return redirect()->route('otp.show');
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
            throw ValidationException::withMessages(['login' => 'The login code could not be emailed just now. Please try again in a few minutes or contact the Administration Section.']);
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
