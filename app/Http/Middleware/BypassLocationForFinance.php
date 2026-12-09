<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BypassLocationForFinance
{
    /**
     * Handle an incoming request.
     *
     * Memastikan user dengan role 'finance' (dan 'superadmin') secara otomatis
     * mem-bypass semua isolasi data lokasi / cabang pada modul Surat Domisili,
     * sehingga dapat melihat, mengelola, membuat, dan mengunduh seluruh data
     * surat domisili dari semua cabang tanpa batasan location_id.
     */
    public function handle(Request $request, Closure $next)
    {
        // 1. Verifikasi status login
        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.'
                ], 401);
            }
            return redirect()->route('login');
        }

        $user = Auth::user();

        // 2. Izinkan role admin, finance, dan superadmin
        if (!in_array($user->role, ['admin', 'finance', 'superadmin'], true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Forbidden. Akses modul surat domisili ditolak.'
                ], 403);
            }
            abort(403, 'Forbidden. Anda tidak memiliki izin untuk mengakses modul Surat Domisili.');
        }

        // 3. Jika user adalah finance atau superadmin, aktifkan flag bypass lokasi
        if (in_array($user->role, ['finance', 'superadmin'], true)) {
            $request->attributes->set('bypass_location', true);
            $request->attributes->set('bypass_role', $user->role);
        }

        return $next($request);
    }
}
