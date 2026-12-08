<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    /** الدخول بالإيميل أو برقم الموبايل */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['login' => ['required', 'string'], 'password' => ['required', 'string']]);

        $login = Str::lower(trim($request->login));
        $key = 'login:'.$login.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['login' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        $field = str_contains($login, '@') ? 'email' : 'phone';
        if (! Auth::attempt([$field => $login, 'password' => $request->password], $request->boolean('remember'))) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
