<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RecoveryController extends Controller
{
    public function form(Request $request, ?string $token = null): View
    {
        abort_unless(config('mail.account_delivery'), 404);
        $mode = $request->routeIs('challenge') ? 'challenge' : ($token ? 'reset' : 'forgot');
        abort_if($mode === 'challenge' && ! $request->session()->has('login_challenge'), 404);

        return view('auth.recovery', compact('mode', 'token'));
    }

    public function send(Request $request): RedirectResponse
    {
        abort_unless(config('mail.account_delivery'), 404);
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $user = User::where('email', $data['email'])->where('status', 'active')->whereNotNull('email_verified_at')->first();
        if ($user) {
            rescue(fn () => Password::sendResetLink($data));
        }

        return back()->with('success', __('apex.link_sent'));
    }

    public function reset(Request $request): RedirectResponse
    {
        abort_unless(config('mail.account_delivery'), 404);
        $data = $request->validate(['email' => ['required', 'email', 'max:190'], 'password' => ['required', 'string', 'confirmed', 'min:10', 'max:72'], 'token' => ['required', 'string']]);
        $status = Password::reset([...$data, 'status' => 'active'], function (User $user, string $password) {
            abort_unless($user->hasVerifiedEmail(), 403);
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $user->audit('password_reset');
        });
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __('apex.invalid')]);
        }

        return redirect()->route('login')->with('success', __('messages.profile_saved'));
    }

    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = $request->user();
        abort_unless(config('mail.account_delivery') && (string) $user->id === $id && hash_equals(sha1($user->email), $hash), 403);
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            $user->audit('email_verified');
        }

        return redirect()->route('profile.edit')->with('success', __('messages.profile_saved'));
    }

    public function resend(Request $request): RedirectResponse
    {
        abort_unless(config('mail.account_delivery'), 404);
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('success', __('apex.link_sent'));
    }

    public function challenge(Request $request, User $user): RedirectResponse
    {
        abort_unless(config('mail.account_delivery') && $user->hasVerifiedEmail(), 503);
        $code = (string) random_int(100000, 999999);
        Mail::raw(__('apex.code').' '.$code, fn ($message) => $message->to($user->email)->subject(__('apex.challenge')));
        $request->session()->regenerate(true);
        $request->session()->put('login_challenge', [
            'id' => $user->id, 'expires' => now()->addMinutes(5)->timestamp, 'attempts' => 0,
            'digest' => Hash::make($code), 'stamp' => hash('sha256', $user->password.$user->email),
        ]);
        $user->audit('challenge_sent');

        return redirect()->route('challenge');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $pending = $request->session()->pull('login_challenge');
        if (! $pending || $pending['expires'] <= now()->timestamp || ! config('mail.account_delivery')) {
            return redirect()->route('login')->withErrors(['code' => __('apex.invalid')]);
        }
        $user = User::where('status', 'active')->where('email_challenge', true)->whereNotNull('email_verified_at')->findOrFail($pending['id']);
        abort_unless(hash_equals($pending['stamp'], hash('sha256', $user->password.$user->email)), 403);
        $code = $request->input('code');
        if (! is_string($code) || ! preg_match('/^\d{6}$/D', $code) || ! Hash::check($code, $pending['digest'])) {
            $user->audit('challenge_failed');
            if (++$pending['attempts'] >= 5) {
                return redirect()->route('login')->withErrors(['code' => __('apex.invalid')]);
            }
            $request->session()->put('login_challenge', $pending);

            return back()->withErrors(['code' => __('apex.invalid')]);
        }
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', Auth::guard()->hashPasswordForCookie($user->password));
        $user->audit('challenge_passed');

        return redirect()->intended(route('dashboard'));
    }
}
