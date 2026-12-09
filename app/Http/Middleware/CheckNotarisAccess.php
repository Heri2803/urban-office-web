<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckNotarisAccess
{
    /**
     * Handle an incoming request for Notaris panel.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login')
                ->with('error', 'Silakan login terlebih dahulu untuk mengakses Portal Notaris.');
        }

        $user = auth()->user();

        // 1. Cek role user harus 'notaris'
        if ($user->role !== 'notaris') {
            return redirect()->route('dashboard.home')
                ->with('error', 'Akses ditolak. Anda tidak memiliki izin akses ke Portal Rekanan Notaris.');
        }

        // 2. Cek apakah profil rekanan notaris sudah dibuat & terhubung
        $profile = $user->notarisProfile;
        if (!$profile) {
            return redirect()->route('dashboard.home')
                ->with('error', 'Profil rekanan Notaris Anda belum terdaftar.');
        }

        // 3. Cek status persetujuan dari Superadmin
        if ($profile->status === 'rejected') {
            return redirect()->route('dashboard.home')
                ->with('error', 'Pengajuan kemitraan Notaris Anda ditolak: ' . ($profile->notes ?? $profile->rejection_reason ?? 'Silakan hubungi tim Superadmin Urban Office.'));
        }

        if ($profile->status === 'suspended') {
            return redirect()->route('dashboard.home')
                ->with('error', 'Akun kemitraan Notaris Anda sedang ditangguhkan sementara.');
        }

        if ($profile->status !== 'approved') {
            return redirect()->route('dashboard.home')
                ->with('warning', 'Akun Notaris Anda sedang dalam proses verifikasi oleh tim Superadmin Urban Office.');
        }

        return $next($request);
    }
}
