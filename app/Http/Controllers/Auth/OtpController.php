<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginOtp;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OtpController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function show(Request $request): View|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('login');
        }

        return view('auth.otp');
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['login' => 'Your login session expired. Please log in again.']);
        }

        $data = $request->validate(['code' => ['required', 'digits:6']], [], ['code' => 'login code']);

        $otp = LoginOtp::where('user_id', $user->id)->whereNull('consumed_at')->latest('id')->first();
        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages(['code' => 'This code has expired. Request a new code.']);
        }

        if (! Hash::check($data['code'], $otp->code_hash)) {
            $otp->increment('attempts');
            Audit::log('auth.otp_failed', 'Wrong login code entered', null, [], $user->id);
            $left = self::MAX_ATTEMPTS - $otp->attempts;
            throw ValidationException::withMessages(['code' => $left > 0 ? "Wrong code. {$left} attempt(s) left." : 'Too many wrong codes. Request a new code.']);
        }

        $otp->forceFill(['consumed_at' => now()])->save();
        $request->session()->forget(['otp_user_id', 'otp_started_at']);

        if (! $user->is_active) {
            return redirect()->route('login')->withErrors(['login' => 'These credentials do not match an active account.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        Audit::log('auth.login', 'Logged in');

        return redirect()->intended(route('dashboard'));
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login');
        }
        $key = 'otp-resend:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['code' => 'Please wait '.RateLimiter::availableIn($key).' seconds before asking for another code.']);
        }
        RateLimiter::hit($key, 300);
        LoginController::issueOtp($user);

        return back()->with('status', 'A new code has been sent to your email.');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('otp_user_id');
        $started = (int) $request->session()->get('otp_started_at');
        if (! $id || now()->timestamp - $started > 15 * 60) {
            return null;
        }

        return User::find($id);
    }
}
