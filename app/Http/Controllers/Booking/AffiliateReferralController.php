<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Models\AffiliateProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AffiliateReferralController extends Controller
{
    /**
     * Menangani Kunjungan Prospek dari Link Referral Tersamar (Contoh: /ref/uo-8X9mK2qL)
     *
     * 1. Menghitung total_clicks secara atomic (Anti-Race Condition).
     * 2. Menanamkan Encrypted Persistent Cookie (30 Hari / 43.200 Menit) dengan HttpOnly & SameSite Lax.
     * 3. Menyimpan flag session bypass before-login.
     * 4. Me-redirect prospek langsung ke formulir pemesanan.
     */
    public function handle(Request $request, string $token)
    {
        $cleanToken = trim(strip_tags($token));

        // Parameterized Eloquent query (Kebal SQL Injection)
        $affiliate = AffiliateProfile::where('referral_token', $cleanToken)
            ->where('is_active', true)
            ->first();

        if (!$affiliate) {
            Log::warning('Affiliate Referral Token Not Found or Inactive', ['token' => $cleanToken]);
            return redirect()->route('dashboard.booking')
                ->with('warning', 'Link referral tidak valid atau telah kedaluwarsa.');
        }

        // 1. Atomic Click Increment (Cegah Race Condition saat banyak klik bersamaan)
        DB::table('affiliate_profiles')
            ->where('id', $affiliate->id)
            ->increment('total_clicks');

        // 2. Buat Encrypted Persistent Cookie (30 Hari / 43.200 Menit)
        // Parameter: name, value, minutes, path, domain, secure, httpOnly, raw, sameSite
        $cookie = cookie(
            'affiliate_ref',
            $cleanToken,
            43200,
            '/',
            null,
            $request->secure(),
            true, // HttpOnly = true (kebal XSS)
            false,
            'Lax' // SameSite = Lax (kebal CSRF)
        );

        // 3. Simpan Session Fallback & Bypass Flag
        session([
            'affiliate_ref'        => $cleanToken,
            'bypass_guest_booking' => true,
        ]);

        Log::info('Affiliate Referral Click Tracked & Cookie Attached', [
            'affiliate_id' => $affiliate->id,
            'token'        => $cleanToken,
            'ip'           => $request->ip(),
        ]);

        // 4. Langsung Arahkan ke Formulir Booking (Bypass /beforelogin)
        return redirect()->route('dashboard.booking')
            ->withCookie($cookie)
            ->with('affiliate_toast', 'Anda memesan melalui link rekomendasi resmi mitra affiliate Urban Office.');
    }
}
