<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureBackofficeAccess
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessBackoffice()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak. Fitur Master Data hanya dapat diakses oleh Superadmin dan Operator Unit.',
                ], 403);
            }

            if ($user && $user->canAccessBi()) {
                abort(403, 'Akses ditolak. Akun pimpinan hanya memiliki akses baca pada modul Business Intelligence.');
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Maaf, akun Anda tidak memiliki izin untuk membuka halaman Master Data. Halaman ini khusus untuk Admin, Operator Sekolah, Kepala Sekolah, dan Ketua Yayasan. Silakan buka layanan lain yang sesuai (seperti LMS atau Portal Wali Murid).',
            ]);
        }

        return $next($request);
    }
}
