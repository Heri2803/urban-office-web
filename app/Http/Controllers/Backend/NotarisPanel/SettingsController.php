<?php

namespace App\Http\Controllers\Backend\NotarisPanel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    /**
     * Display settings page.
     */
    public function index()
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        return view('layouts.notarispanel.settings.index', compact('user', 'profile'));
    }

    /**
     * Update notaris partner profile information.
     */
    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        $request->validate([
            'office_name'    => 'required|string|max:255',
            'phone'          => 'required|string|max:20',
            'office_address' => 'required|string|max:500',
            'city'           => 'required|string|max:100',
            'sk_number'      => 'required|string|max:100',
            'npwp'           => 'nullable|string|max:50',
            'name'           => 'required|string|max:255',
        ]);

        $user->update([
            'name'      => $request->input('name'),
            'telephone' => $request->input('phone'),
        ]);

        $profile->update([
            'nama_lengkap'  => $request->input('office_name'),
            'phone'         => $request->input('phone'),
            'alamat_kantor' => $request->input('office_address'),
            'wilayah_kerja' => $request->input('city'),
            'nomor_sk'      => $request->input('sk_number'),
        ]);

        return back()->with('success', 'Profil rekanan Notaris berhasil diperbarui.');
    }

    /**
     * Update bank account information for payouts.
     */
    public function updateBank(Request $request)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        $request->validate([
            'bank_name'           => 'required|string|max:100',
            'bank_account_number' => 'required|string|max:50',
            'bank_account_holder' => 'required|string|max:255',
        ]);

        $profile->update([
            'bank_name'           => strtoupper(trim($request->input('bank_name'))),
            'bank_account_number' => trim($request->input('bank_account_number')),
            'bank_account_holder' => trim($request->input('bank_account_holder')),
        ]);

        return back()->with('success', 'Informasi rekening bank pencairan berhasil disimpan.');
    }

    /**
     * Update user password.
     */
    public function updatePassword(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'current_password' => 'required|current_password',
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);

        $user->update([
            'password' => Hash::make($request->input('password')),
        ]);

        return back()->with('success', 'Kata sandi akun Anda berhasil diperbarui.');
    }
}
