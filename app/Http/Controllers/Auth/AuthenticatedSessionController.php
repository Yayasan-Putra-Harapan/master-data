<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\ActivityLogger;
use App\Services\SsoClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(SsoClient $sso): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
            'ssoEnabled' => $sso->isEnabled(),
            'ssoLogoutUrl' => $sso->isEnabled() ? $sso->logoutUrl($sso->redirectUri()) : null,
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, SsoClient $sso): RedirectResponse
    {
        abort_if($sso->isEnabled(), 403, 'Login password lokal dinonaktifkan. Silakan masuk menggunakan SSO.');

        $request->authenticate();

        $request->session()->regenerate();

        $defaultRoute = $request->user()?->homeRouteName() ?? 'dashboard';

        return redirect()->intended(route($defaultRoute, absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request, SsoClient $sso): SymfonyResponse
    {
        if ($user = $request->user()) {
            ActivityLogger::log('logout', "Logout web untuk pengguna: {$user->name} ({$user->email})", $user);
        }

        $idTokenHint = $request->session()->pull('sso_id_token');

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($sso->isEnabled()) {
            return Inertia::location($sso->logoutUrl(
                $sso->redirectUri(),
                is_string($idTokenHint) ? $idTokenHint : null,
            ));
        }

        return redirect('/');
    }
}
