<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use App\Mail\ResetPasswordOtpMail;




class ForgotPasswordController extends Controller
{
    // Tampilkan form forgot password (halaman UI Anda)
    public function showLinkRequestForm()
    {
        // Ganti 'auth.forgot-password' dengan nama view yang benar
        return view('auth.forgot-password'); 
    }

    // TAHAP 1: Kirim Kode OTP ke Email
    public function sendOtp(Request $request)
{
    // 1. Validasi Email
    $request->validate(['email' => 'required|email']);
    $email = $request->email;

    // 2. Cek apakah email terdaftar di tabel users
    $user = User::where('email', $email)->first();
    if (!$user) {
        return response()->json(['message' => 'Email tidak terdaftar.'], 404);
    }

    // 3. Generate Kode OTP (6 digit acak)
    $otp = random_int(100000, 999999);

    // 4. Simpan HASH dari OTP ke tabel password_reset_tokens
    DB::table('password_reset_tokens')->where('email', $email)->delete();
    DB::table('password_reset_tokens')->insert([
        'email'      => $email,
        'token'      => Hash::make((string) $otp),  // <-- HARUS di-hash
        'created_at' => now()
    ]);
    Cache::forget('otp_attempts:' . strtolower($email));

    // 5. Kirim OTP via email (SMTP info@urbanoffice.id)
    Mail::to($email)->send(new ResetPasswordOtpMail($otp));

    return response()->json(['message' => 'OTP berhasil dikirim ke email.']);
}


    // TAHAP 2: Verifikasi OTP (Akan dipanggil dari form di dalam modal)
    public function verifyOtp(Request $request)
{
    $request->validate([
        'email' => 'required|email',
        'otp' => 'required|digits:6',
    ]);

    $emailKey = strtolower(trim($request->email));
    $attemptCacheKey = 'otp_attempts:' . $emailKey;

    // 1. Ambil record berdasarkan email (masa berlaku 15 menit)
    $record = DB::table('password_reset_tokens')
        ->where('email', $request->email)
        ->where('created_at', '>', now()->subMinutes(15))
        ->first();

    // 2. Cek apakah ada record dan cocok dengan OTP (tanpa mencatat OTP plaintext ke log)
    if (!$record || !Hash::check((string) $request->otp, $record->token)) {
        $attempts = (int) Cache::get($attemptCacheKey, 0) + 1;
        Cache::put($attemptCacheKey, $attempts, now()->addMinutes(15));
        if ($attempts >= 5) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            Cache::forget($attemptCacheKey);
            return response()->json(['message' => 'Terlalu banyak percobaan gagal. Silakan minta kode OTP baru.'], 429);
        }

        return response()->json(['message' => 'Kode OTP tidak valid atau sudah kadaluarsa.'], 400);
    }

    Cache::forget($attemptCacheKey);

    // 3. Hapus OTP lama
    DB::table('password_reset_tokens')->where('email', $request->email)->delete();

    // 4. Buat token baru untuk reset password
    $reset_token = Str::random(60);
    DB::table('password_reset_tokens')->insert([
        'email' => $request->email,
        'token' => Hash::make($reset_token),
        'created_at' => now()
    ]);

    // 5. Kirim response sukses dengan redirect URL
    return response()->json([
        'success' => true,
        'message' => 'OTP berhasil diverifikasi.',
        'token' => $reset_token
    ]);
}


// TAHAP 3: Proses Reset Password (setelah user mengisi form ganti password)
    public function store(Request $request): RedirectResponse
{
    $request->validate([
        'token' => ['required'],
        'email' => ['required', 'email'],
        'password' => ['required', 'confirmed', PasswordRule::defaults()],
    ]);

    // 1. Ambil record token dari DB (berlaku 30 menit)
    $reset = DB::table('password_reset_tokens')
        ->where('email', $request->email)
        ->where('created_at', '>', now()->subMinutes(30))
        ->first();

    if (!$reset) {
        return back()->withErrors(['email' => 'Token reset tidak ditemukan.']);
    }

    // 2. Cek apakah token valid (pakai Hash::check, karena di-sendOtp() sudah di-hash)
    if (!Hash::check($request->token, $reset->token)) {
        return back()->withErrors(['token' => 'Token reset tidak valid.']);
    }

    // 3. Update password user
    $user = User::where('email', $request->email)->first();
    if ($user) {
        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        // 4. Hapus token setelah dipakai
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        event(new PasswordReset($user));
    }

    return redirect()->route('login')->with('status', 'Password berhasil direset, silakan login dengan password baru.');
}

}
