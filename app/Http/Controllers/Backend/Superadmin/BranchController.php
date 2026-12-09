<?php

namespace App\Http\Controllers\Backend\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Location;
use App\Models\Mitra;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    /**
     * Daftar semua cabang (lintas mitra) untuk halaman Branch Management.
     * Superadmin bypass LocationScope, jadi semua cabang tampil.
     */
    public function index()
    {
        return view('layouts.superadmin.branches-all', [
            'branches' => $this->branchPayload(),
            'mitras'   => Mitra::orderBy('nama_lengkap_ktp')->get(['id', 'nama_lengkap_ktp']),
            'cities'   => City::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Bentuk data cabang sesuai kontrak yang dipakai komponen Alpine di view.
     */
    private function branchPayload()
    {
        // Revenue (transaksi lunas) per cabang — satu query agregat.
        $revenueByLoc = Transaction::where('status', 'like', 'settlement%')
            ->select('location_id', DB::raw('SUM(gross_amount) as rev'))
            ->groupBy('location_id')
            ->pluck('rev', 'location_id');

        $locations = Location::with(['city:id,name', 'mitra:id,nama_lengkap_ktp', 'admins:id,name,email,location_id', 'rooms.roomType'])
            ->withCount('rooms')
            ->orderBy('name')
            ->get();

        return $locations->map(function (Location $loc) use ($revenueByLoc) {
            return [
                'id'        => $loc->id,
                'mitra'     => optional($loc->mitra)->nama_lengkap_ktp ?? 'Tanpa Mitra',
                'mitra_id'  => $loc->mitra_id,
                'name'      => $loc->name,
                'city'      => optional($loc->city)->name,
                'city_id'   => $loc->city_id,
                'address'   => $loc->address,
                'phone'     => $loc->phone,
                'rooms'     => $loc->rooms_count,
                'admins'    => $loc->admins->count(),
                'revenue'   => (float) ($revenueByLoc[$loc->id] ?? 0),
                'status'    => $loc->is_active ? 'active' : 'inactive',
                'openTime'  => $loc->open_time ?? '08:00',
                'closeTime' => $loc->close_time ?? '17:00',
                'adminList' => $loc->admins->map(fn ($a) => [
                    'id' => $a->id, 'name' => $a->name, 'email' => $a->email,
                ])->values(),
                'roomList'  => $loc->rooms->map(fn ($r) => [
                    'id'       => $r->id,
                    'name'     => $r->name ?: ('Room ' . $r->room_number),
                    'number'   => $r->room_number,
                    'status'   => $r->status ?: 'available',
                    'type'     => optional($r->roomType)->name ?: 'Private Office',
                    'capacity' => $r->capacity ?: 1,
                    'price'    => $r->price ? 'Rp ' . number_format($r->price, 0, ',', '.') : '-',
                ])->values(),
            ];
        })->values();
    }

    public function store(Request $request)
    {
        $data = $this->validateBranch($request);
        Location::create($data);

        return response()->json([
            'success'  => true,
            'message'  => 'Cabang berhasil ditambahkan.',
            'branches' => $this->branchPayload(),
        ]);
    }

    public function update(Request $request, Location $location)
    {
        $data = $this->validateBranch($request);
        $location->update($data);

        return response()->json([
            'success'  => true,
            'message'  => 'Cabang berhasil diperbarui.',
            'branches' => $this->branchPayload(),
        ]);
    }

    public function toggleStatus(Location $location)
    {
        $location->update(['is_active' => ! $location->is_active]);

        return response()->json([
            'success'  => true,
            'message'  => $location->is_active ? 'Cabang diaktifkan.' : 'Cabang dinonaktifkan.',
            'branches' => $this->branchPayload(),
        ]);
    }

    public function destroy(Location $location)
    {
        // Cegah hapus cabang yang masih punya data terkait.
        if ($location->transactions()->exists() || $location->rooms()->exists() || $location->users()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cabang tidak bisa dihapus karena masih memiliki transaksi/room/admin. Nonaktifkan saja.',
            ], 422);
        }

        $location->delete();

        return response()->json([
            'success'  => true,
            'message'  => 'Cabang dihapus.',
            'branches' => $this->branchPayload(),
        ]);
    }

    private function validateBranch(Request $request): array
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'mitra_id'   => ['nullable', 'exists:mitra,id'],
            'city_id'    => ['nullable', 'exists:citys,id'],
            'address'    => ['required', 'string', 'max:1000'],
            'phone'      => ['nullable', 'string', 'max:30'],
            'open_time'  => ['nullable', 'string', 'max:5'],
            'close_time' => ['nullable', 'string', 'max:5'],
            'is_active'  => ['boolean'],
        ]);

        return $validated;
    }
}
