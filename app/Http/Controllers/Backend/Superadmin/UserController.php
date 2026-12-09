<?php

namespace App\Http\Controllers\Backend\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Mitra;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Halaman User Management — kelola Admin Receptionist (role=admin) semua cabang.
     */
    public function index()
    {
        return view('layouts.superadmin.user-manage-all', [
            'mitras'   => $this->mitraPayload(),
            'branches' => $this->branchPayload(),
            'admins'   => $this->adminPayload(),
        ]);
    }

    private function mitraPayload()
    {
        return Mitra::orderBy('nama_lengkap_ktp')
            ->get(['id', 'nama_lengkap_ktp'])
            ->map(fn ($m) => ['id' => $m->id, 'name' => $m->nama_lengkap_ktp ?? 'Tanpa Nama'])
            ->values();
    }

    private function branchPayload()
    {
        return Location::with('mitra:id,nama_lengkap_ktp')
            ->orderBy('name')
            ->get(['id', 'name', 'mitra_id'])
            ->map(fn ($l) => [
                'id'        => $l->id,
                'mitraId'   => $l->mitra_id,
                'name'      => $l->name,
                'mitraName' => optional($l->mitra)->nama_lengkap_ktp ?? 'Tanpa Mitra',
            ])
            ->values();
    }

    private function adminPayload()
    {
        return User::where('role', 'admin')
            ->with(['location:id,name,mitra_id', 'location.mitra:id,nama_lengkap_ktp'])
            ->orderBy('name')
            ->get()
            ->map(function (User $u) {
                $initial = collect(explode(' ', trim($u->name)))
                    ->map(fn ($w) => Str::substr($w, 0, 1))
                    ->join('');

                return [
                    'id'         => $u->id,
                    'name'       => $u->name,
                    'initial'    => Str::upper(Str::substr($initial, 0, 2)),
                    'email'      => $u->email,
                    'phone'      => $u->telephone,
                    'branchId'   => $u->location_id,
                    'branchName' => optional($u->location)->name ?? 'Belum ditugaskan',
                    'mitraId'    => optional($u->location)->mitra_id,
                    'mitraName'  => optional(optional($u->location)->mitra)->nama_lengkap_ktp ?? '-',
                    'role'       => 'Branch Admin',
                    'status'     => $u->is_active ? 'active' : 'inactive',
                    'lastLogin'  => optional($u->updated_at)->diffForHumans() ?? '-',
                ];
            })
            ->values();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'   => ['required', 'string', 'max:255'],
            'email'  => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'  => ['nullable', 'string', 'max:30'],
            'branch' => ['required', 'exists:locations,id'],
            'status' => ['required', 'in:active,inactive,pending'], // pending diperlakukan non-aktif
        ]);

        $location = Location::findOrFail($data['branch']);
        $tempPassword = Str::random(10);

        User::create([
            'name'        => $data['name'],
            'email'       => $data['email'],
            'telephone'   => $data['phone'] ?? null,
            'password'    => $tempPassword, // cast 'hashed' meng-hash otomatis
            'role'        => 'admin',
            'location_id' => $location->id,
            'mitra_id'    => $location->mitra_id, // konsisten: mitra mengikuti cabang
            'is_active'   => $data['status'] === 'active',
        ]);

        return response()->json([
            'success'      => true,
            'message'      => "Admin {$data['name']} ditambahkan. Password sementara: {$tempPassword}",
            'tempPassword' => $tempPassword,
            'admins'       => $this->adminPayload(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureAdmin($user);

        $data = $request->validate([
            'name'   => ['required', 'string', 'max:255'],
            'email'  => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'  => ['nullable', 'string', 'max:30'],
            'branch' => ['required', 'exists:locations,id'],
            'status' => ['required', 'in:active,inactive,pending'], // pending diperlakukan non-aktif
        ]);

        $location = Location::findOrFail($data['branch']);

        $user->update([
            'name'        => $data['name'],
            'email'       => $data['email'],
            'telephone'   => $data['phone'] ?? null,
            'location_id' => $location->id,
            'mitra_id'    => $location->mitra_id,
            'is_active'   => $data['status'] === 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Data admin {$user->name} diperbarui.",
            'admins'  => $this->adminPayload(),
        ]);
    }

    public function resetPassword(User $user)
    {
        $this->ensureAdmin($user);

        $tempPassword = Str::random(10);
        $user->update(['password' => $tempPassword]);

        return response()->json([
            'success'      => true,
            'message'      => "Password {$user->name} direset. Password baru: {$tempPassword}",
            'tempPassword' => $tempPassword,
        ]);
    }

    public function toggleStatus(User $user)
    {
        $this->ensureAdmin($user);

        $user->update(['is_active' => ! $user->is_active]);

        return response()->json([
            'success' => true,
            'message' => "Admin {$user->name} " . ($user->is_active ? 'diaktifkan.' : 'dinonaktifkan.'),
            'admins'  => $this->adminPayload(),
        ]);
    }

    /**
     * Pengaman: endpoint ini hanya untuk mengelola user ber-role admin.
     */
    private function ensureAdmin(User $user): void
    {
        abort_unless($user->role === 'admin', 403, 'Hanya user Admin yang dapat dikelola di sini.');
    }
}
