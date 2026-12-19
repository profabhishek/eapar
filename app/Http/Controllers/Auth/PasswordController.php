<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Captcha;
use App\Support\Audit;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Set-password (invite), forgot-password and change-password.
 */
class PasswordController extends Controller
{
    public function forgotForm(): View
    {
        return view('auth.forgot');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'captcha' => ['required', 'string', 'max:10'],
        ], [], ['captcha' => 'security code']);
        if (! Captcha::check($data['captcha'])) {
            throw ValidationException::withMessages(['captcha' => 'The security code did not match. Please type the characters in the new image.']);
        }
        $key = 'forgot:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many requests. Try again later.']);
        }
        RateLimiter::hit($key, 3600);

        $user = User::where('email', Str::lower($data['email']))->where('is_active', true)->first();
        if ($user) {
            Password::sendResetLink(['email' => $user->email]);
            Audit::log('auth.reset_requested', 'Password reset link requested', $user, [], $user->id);
        }

        // Same answer whether or not the email exists.
        return back()->with('status', 'If this email belongs to an active account, a link to set a new password has been sent.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                if (! $user->is_active) {
                    return;
                }
                $user->forceFill([
                    'password' => $password,
                    'password_changed_at' => now(),
                    'remember_token' => Str::random(60),
                ])->save();
                event(new PasswordReset($user));
                Audit::log('auth.password_set', 'Password set using emailed link', $user, [], $user->id);
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Your password has been set. You can now log in.')
            : back()->withErrors(['email' => 'This link is invalid or has expired. Ask for a new one.']);
    }

    public function editForm(): View
    {
        return view('auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordRule::defaults()],
        ]);
        $user->forceFill(['password' => $request->input('password'), 'password_changed_at' => now()])->save();
        Audit::log('auth.password_changed', 'Changed own password');

        return redirect()->route('dashboard')->with('status', 'Your password has been changed.');
    }
}
