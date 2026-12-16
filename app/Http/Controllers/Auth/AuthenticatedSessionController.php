<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $challenge = null;
        $signedIn = Auth::attemptWhen([...$credentials, 'status' => 'active'], function ($user) use (&$challenge) {
            if ($user->email_challenge) {
                $challenge = $user;

                return false;
            }

            return true;
        }, $request->boolean('remember'));
        if ($challenge) {
            return app(RecoveryController::class)->challenge($request, $challenge);
        }
        if (! $signedIn) {
            return back()->withErrors(['email' => __('messages.auth_failed')])->onlyInput('email');
        }

        $request->session()->forget('login_challenge');
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', Auth::guard()->hashPasswordForCookie($request->user()->password));

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
