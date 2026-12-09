<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureFinance
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // 1. Cek login
        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.'
                ], 401);
            }
            return redirect()->route('login');
        }

        // 2. Cek wewenang role: Hanya Finance dan Superadmin yang diizinkan (Role Admin dilarang)
        if (!in_array(Auth::user()->role, ['finance', 'superadmin'], true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Forbidden. Akses khusus untuk Finance.'
                ], 403);
            }
            abort(403, 'Forbidden. Akses khusus untuk Finance.');
        }

        return $next($request);
    }
}
