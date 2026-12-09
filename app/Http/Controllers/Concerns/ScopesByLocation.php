<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\Auth;

/**
 * Filter data berdasarkan location_id admin yang sedang login.
 *
 * Multi-branch isolation:
 *  - Superadmin & Finance: bypass filter lokasi (melihat semua cabang).
 *  - Regular Admin: dibatasi hanya melihat data di cabang (location_id) miliknya.
 */
trait ScopesByLocation
{
    /**
     * Daftar user_id superadmin sementara (dari config/access.php).
     *
     * @return array<int>
     */
    protected function superadminUserIds(): array
    {
        return config('access.superadmin_user_ids', []);
    }

    /**
     * Apakah user login adalah superadmin sementara (pengganti role superadmin).
     * Dipakai untuk hak yang lebih tinggi dari sekadar lihat-semua, mis. mengubah
     * pengaturan global (paket bonus). Role finance TIDAK termasuk di sini.
     */
    protected function isSuperadminSubstitute(): bool
    {
        $user = Auth::user();

        return $user && ($user->role === 'superadmin' || in_array((int) $user->id, $this->superadminUserIds(), true));
    }

    /**
     * Apakah user login boleh melihat semua lokasi (tanpa filter).
     * Superadmin dan Finance memiliki akses lintas-cabang (company-wide).
     */
    protected function canBypassLocation(): bool
    {
        // 1. Cek flag middleware bypass (misal dari BypassLocationForFinance)
        if (request()->attributes->get('bypass_location', false) === true) {
            return true;
        }

        $user = Auth::user();

        if (!$user) {
            return false;
        }

        // Role superadmin dan finance bersifat lintas-lokasi (melihat semua lokasi).
        if ($user->role === 'superadmin' || $user->role === 'finance') {
            return true;
        }

        // Whitelist superadmin sementara (dari config)
        return $this->isSuperadminSubstitute();
    }

    /**
     * location_id admin yang login (null jika user bypass).
     */
    protected function currentLocationId(): ?int
    {
        if ($this->canBypassLocation()) {
            return null;
        }

        return optional(Auth::user())->location_id;
    }

    /**
     * Terapkan filter lokasi ke query builder mana pun.
     *  - User bypass (ID 5)      : query tidak difilter (semua lokasi).
     *  - Admin biasa             : hanya location_id miliknya.
     *  - Admin tanpa location_id : fail-closed (tidak ada data).
     *
     * @param  mixed  $query  Eloquent Builder atau Query Builder
     * @param  string $column Nama kolom lokasi (default 'location_id')
     * @return mixed
     */
    protected function applyLocationScope($query, string $column = 'location_id')
    {
        if ($this->canBypassLocation()) {
            return $query;
        }

        $locationId = optional(Auth::user())->location_id;

        // Admin tanpa lokasi tidak boleh melihat data apa pun.
        if (is_null($locationId)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where($column, $locationId);
    }

    /**
     * Terapkan filter lokasi lewat relasi (untuk model yang tidak punya
     * kolom location_id sendiri, mis. Invoice → transaction).
     *
     * @param  mixed  $query    Eloquent Builder
     * @param  string $relation Nama relasi yang memuat location_id (mis. 'transaction')
     * @param  string $column   Nama kolom lokasi pada relasi (default 'location_id')
     * @return mixed
     */
    protected function applyLocationScopeVia($query, string $relation, string $column = 'location_id')
    {
        if ($this->canBypassLocation()) {
            return $query;
        }

        $locationId = optional(Auth::user())->location_id;

        if (is_null($locationId)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas($relation, fn($q) => $q->where($column, $locationId));
    }

    /**
     * Pastikan user boleh mengakses record pada lokasi tertentu, atau abort 403.
     * Dipakai pada endpoint aksi per-ID (route-model binding) untuk mencegah
     * admin membuka/mengubah data lokasi cabang lain via tebak ID (IDOR).
     * User bypass (ID 5 / finance) selalu lolos.
     *
     * @param int|string|null $locationId location_id milik record yang diakses
     */
    protected function authorizeLocationId($locationId): void
    {
        if ($this->canBypassLocation()) {
            return;
        }

        $userLocationId = optional(Auth::user())->location_id;

        if (is_null($userLocationId) || (int) $locationId !== (int) $userLocationId) {
            abort(403, 'Anda tidak memiliki akses ke data lokasi ini.');
        }
    }

    /**
     * Scope query User (customer) ke mereka yang memiliki transaksi di cabang admin login.
     * Superadmin & Finance bypass filter ini.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    protected function scopeCustomersByBranch($query)
    {
        if ($this->canBypassLocation()) {
            return $query->where('role', 'customer');
        }

        $locationId = optional(Auth::user())->location_id;
        if (is_null($locationId)) {
            return $query->whereRaw('1 = 0');
        }

        $customerIds = \App\Models\Transaction::where('location_id', $locationId)
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id');

        return $query->where('role', 'customer')->whereIn('id', $customerIds);
    }
}