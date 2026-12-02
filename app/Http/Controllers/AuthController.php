<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function showLogin(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'seller.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $key = mb_strtolower($validated['username']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts('login:'.$key, 5)) {
            $this->audit->record($request, 'login_rate_limited');
            throw ValidationException::withMessages([
                'username' => 'Trop de tentatives. Réessayez dans une minute.',
            ]);
        }

        if (! Auth::attempt([
            'username' => $validated['username'],
            'password' => $validated['password'],
            'is_active' => true,
        ])) {
            RateLimiter::hit('login:'.$key, 60);
            $this->audit->record($request, 'login_failed');

            throw ValidationException::withMessages(['username' => 'Identifiants invalides ou compte désactivé.']);
        }

        RateLimiter::clear('login:'.$key);
        $request->session()->regenerate();
        $this->audit->record($request, 'login_succeeded');

        return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'seller.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->audit->record($request, 'logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
