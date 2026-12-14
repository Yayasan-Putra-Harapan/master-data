<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SsoClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class SsoController extends Controller
{
    public function __construct(private SsoClient $sso) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->sso->isEnabled()) {
            return redirect()->route('login');
        }

        $state = Str::random(40);
        $nonce = Str::random(40);

        $request->session()->put('sso_state', $state);
        $request->session()->put('sso_nonce', $nonce);

        return redirect()->away($this->sso->authorizationUrl($state, $nonce));
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->sso->isEnabled()) {
            return redirect()->route('login');
        }

        if (! $request->filled('code') && ! $request->filled('error')) {
            return redirect()->route('login')
                ->with('status', 'Anda telah keluar dari sistem.');
        }

        if ($request->filled('error')) {
            $description = $request->string('error_description')->value()
                ?: $request->string('error')->value();

            return redirect()->route('login')
                ->withErrors(['sso' => "Login SSO dibatalkan: {$description}"]);
        }

        $expectedState = $request->session()->pull('sso_state');
        $expectedNonce = $request->session()->pull('sso_nonce');
        $receivedState = $request->input('state');

        if (
            ! is_string($expectedState) || $expectedState === '' ||
            ! is_string($expectedNonce) || $expectedNonce === '' ||
            ! is_string($receivedState) || ! hash_equals($expectedState, $receivedState)
        ) {
            return redirect()->route('login')
                ->withErrors(['sso' => 'Sesi login SSO tidak valid atau kedaluwarsa. Silakan coba lagi.']);
        }

        try {
            $tokenResponse = $this->sso->exchangeCode($request->string('code')->value());
            $claims = $this->sso->verifyIdToken((string) $tokenResponse['id_token'], $expectedNonce);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')
                ->withErrors(['sso' => 'Gagal memverifikasi otentikasi SSO. Silakan coba lagi.']);
        }

        $user = User::query()->find((int) ($claims['sub'] ?? 0));

        if (! $user) {
            return redirect()->route('login')
                ->withErrors(['sso' => 'Akun SSO Anda tidak ditemukan di database Master Data.']);
        }

        if (! $user->is_aktif || ($claims['is_aktif'] ?? true) === false) {
            return redirect()->route('login')
                ->withErrors(['sso' => 'Akun pengguna ini berstatus non-aktif. Silakan hubungi administrator.']);
        }

        if (! $user->canAccessPortal()) {
            return redirect()->route('login')
                ->withErrors([
                    'sso' => 'Maaf, akun Anda tidak memiliki izin untuk membuka halaman Master Data. Halaman ini khusus untuk Admin, Operator Sekolah, Kepala Sekolah, dan Ketua Yayasan. Silakan buka layanan lain yang sesuai (seperti LMS, Portal Alumni, atau Portal Wali Murid).',
                ]);
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->put('sso_id_token', (string) $tokenResponse['id_token']);

        ActivityLogger::log('login', "Login SSO berhasil untuk pengguna: {$user->name} ({$user->email})", $user);

        return redirect()->intended(route($user->homeRouteName(), absolute: false));
    }
}
