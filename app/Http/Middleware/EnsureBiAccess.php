<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureBiAccess
{
    /**
     * Allow access to Business Intelligence features for Superadmin, Ketua Yayasan, and Kepala Sekolah.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessBi()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak. Modul Business Intelligence khusus untuk Superadmin, Ketua Yayasan, dan Kepala Sekolah.',
                ], 403);
            }

            if ($user && $user->canAccessBackoffice()) {
                abort(403, 'Akses ditolak. Modul Business Intelligence khusus untuk Superadmin, Ketua Yayasan, dan Kepala Sekolah.');
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => "Akun Anda bertipe '{$user?->role}'. Anda tidak memiliki otoritas mengakses portal Master Data & Business Intelligence.",
            ]);
        }

        return $next($request);
    }
}
