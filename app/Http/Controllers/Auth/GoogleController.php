<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GoogleController extends Controller
{
    public function redirectToGoogle(Request $request)
    {
        $isAffiliateCheckout = $request->has('affiliate_checkout') || $request->query('affiliate_checkout') == '1';
        $redirectTo = $request->query('redirect_to');

        $oauthNonce = Str::random(40);
        session(['google_oauth_nonce' => $oauthNonce]);

        // Simpan ke session sebagai fallback
        if ($isAffiliateCheckout) {
            session(['affiliate_checkout' => true]);
        }
        if ($redirectTo) {
            session(['google_redirect_to' => $redirectTo]);
        }
        session()->save();

        // Gunakan parameter state OAuth2 disertai nonce terikat sesi (anti Login CSRF)
        $stateParams = ['nonce' => $oauthNonce];
        if ($isAffiliateCheckout) {
            $stateParams['affiliate_checkout'] = 1;
        }
        if ($redirectTo) {
            $stateParams['redirect_to'] = $redirectTo;
        }

        $driver = Socialite::driver('google')->stateless();
        $driver->with(['state' => http_build_query($stateParams)]);

        return $driver->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            // Verifikasi OAuth2 state nonce sebelum menukar kode atau login (anti Login CSRF)
            $stateRaw = (string) $request->input('state', '');
            $stateData = [];
            if ($stateRaw !== '') {
                parse_str($stateRaw, $stateData);
            }
            $expectedNonce = (string) $request->session()->pull('google_oauth_nonce', '');
            $providedNonce = is_string($stateData['nonce'] ?? null) ? $stateData['nonce'] : '';
            if ($expectedNonce === '' || $providedNonce === '' || !hash_equals($expectedNonce, $providedNonce)) {
                Log::warning('Google OAuth callback rejected due to invalid or missing CSRF state nonce.', [
                    'ip' => $request->ip(),
                ]);
                return redirect()->route('home')
                    ->with('error', 'Sesi login Google kedaluwarsa atau tidak valid. Silakan coba masuk kembali.');
            }

            $googleUser = Socialite::driver('google')->stateless()->user();

            $rawUser = property_exists($googleUser, 'user') && is_array($googleUser->user) ? $googleUser->user : [];
            if (array_key_exists('email_verified', $rawUser) && ! $rawUser['email_verified']) {
                return redirect('/login')->with('error', 'Email Google Anda belum terverifikasi.');
            }

            $email = strtolower(trim((string) $googleUser->getEmail()));
            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

            if (!$user) {
                $user = User::create([
                    'name'      => $googleUser->getName(),
                    'email'     => $email,
                    'password'  => Hash::make(Str::random(32)),
                    'google_id' => $googleUser->getId(),
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
            } else {
                // Anti pre-hijacking: jika akun lama dibuat lewat /register tanpa verifikasi,
                // reset password tak terverifikasinya saat pemilik sah masuk melalui Google.
                $updates = [
                    'google_id'         => $googleUser->getId(),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ];
                if (is_null($user->email_verified_at) && empty($user->google_id)) {
                    $updates['password'] = Hash::make(Str::random(32));
                    $updates['remember_token'] = Str::random(60);
                }
                $user->forceFill($updates)->save();
            }

            // Tautkan transaksi manual terdahulu (yang user_id masih null) ke akun terverifikasi ini
            \App\Models\Transaction::whereNull('user_id')
                ->whereRaw('LOWER(email) = ?', [$email])
                ->update(['user_id' => $user->id]);

            Auth::login($user);
            $request->session()->regenerate();

            // Baca state dari query string (kebal dari masalah session hilang antar domain)
            $stateRaw = $request->input('state');
            $stateData = [];
            if ($stateRaw) {
                parse_str($stateRaw, $stateData);
            }

            $isAffiliateCheckout = !empty($stateData['affiliate_checkout']) || session('affiliate_checkout');
            $customRedirect = $stateData['redirect_to'] ?? session('google_redirect_to');

            session()->forget(['affiliate_checkout', 'google_redirect_to']);

            // Jika datang dari proses checkout booking, kembalikan ke booking form
            if ($isAffiliateCheckout) {
                return redirect('/dashboard/bookingform?resume_checkout=1#booking-summary-section')
                    ->with('success', 'Berhasil masuk dengan akun Google. Silakan lanjutkan pembayaran.');
            }

            if ($customRedirect && is_string($customRedirect)) {
                $customRedirect = trim($customRedirect);
                $hasControlOrSlash = preg_match('/[\r\n\\\\\x00-\x1f]/', $customRedirect) === 1;
                if (! $hasControlOrSlash) {
                    $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
                    $redirectHost = parse_url($customRedirect, PHP_URL_HOST);
                    $isSafeRelative = str_starts_with($customRedirect, '/') && ! str_starts_with($customRedirect, '//');
                    $isSafeSameHost = $redirectHost && $appHost && strcasecmp($redirectHost, $appHost) === 0
                        && in_array(strtolower((string) parse_url($customRedirect, PHP_URL_SCHEME)), ['http', 'https'], true);
                    if ($isSafeRelative || $isSafeSameHost) {
                        return redirect($customRedirect);
                    }
                }
            }

            return redirect('/dashboard/home');
        } catch (\Exception $e) {
            Log::error('Google login error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return redirect('/login')->with('error', 'Google login gagal, coba lagi.');
        }
    }
}