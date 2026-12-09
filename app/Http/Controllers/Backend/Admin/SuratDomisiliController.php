<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Models\SuratDomisili;
use App\Models\Transaction;
use App\Models\Contract;
use App\Models\Location;
use App\Traits\DocumentHelperTrait;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SuratDomisiliController extends Controller
{
    use ScopesByLocation, DocumentHelperTrait;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if (!$user || !in_array($user->role, ['admin', 'superadmin', 'finance'], true)) {
                abort(403, 'Unauthorized. Hanya admin yang dapat mengakses halaman ini.');
            }
            return $next($request);
        });
    }

    /**
     * Tampilkan halaman utama daftar Surat Keterangan Domisili.
     */
    public function index(Request $request)
    {
        $query = SuratDomisili::with(['location.city', 'transaction', 'contract', 'creator'])
            ->latest('issued_date')
            ->latest('id');

        // Terapkan isolasi lokasi multi-cabang (admin cabang hanya melihat cabangnya)
        $this->applyLocationScope($query);

        // Filter Pencarian (Nomor surat, nama perusahaan, nama penyewa)
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('tenant_name', 'like', "%{$search}%")
                  ->orWhereHas('contract', function ($cq) use ($search) {
                      $cq->where('contract_number', 'like', "%{$search}%");
                  });
            });
        }

        // Filter Rentang Tanggal Terbit
        if ($request->filled('date_from')) {
            $query->whereDate('issued_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('issued_date', '<=', $request->date_to);
        }

        // Filter Lokasi (khusus role bypass: superadmin / finance)
        if ($this->canBypassLocation() && $request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        $suratDomisilis = $query->paginate(10)->withQueryString();

        // Statistik ringkas (ter-scope sesuai cabang admin / company-wide)
        $statsBase = SuratDomisili::query();
        $this->applyLocationScope($statsBase);

        $now = now();
        $stats = [
            'total'      => (clone $statsBase)->count(),
            'this_month' => (clone $statsBase)->whereMonth('issued_date', $now->month)
                                             ->whereYear('issued_date', $now->year)->count(),
            'this_year'  => (clone $statsBase)->whereYear('issued_date', $now->year)->count(),
        ];

        // Daftar lokasi yang diizinkan untuk admin saat ini
        $locations = $this->getAccessibleLocations();

        // Default location & suggested nomor surat
        $defaultLocation = $this->getDefaultLocation($locations);
        $suggestedNomorSurat = SuratDomisili::generateNextNomorSurat($defaultLocation);
        $canBypass = $this->canBypassLocation();

        return view('layouts.admin.surat-domisili-index', compact(
            'suratDomisilis',
            'stats',
            'locations',
            'defaultLocation',
            'suggestedNomorSurat',
            'canBypass'
        ));
    }

    /**
     * API JSON: Mengambil daftar transaksi/kontrak VO aktif untuk auto-complete modal.
     */
    public function getVoCandidates(Request $request)
    {
        $query = Transaction::with([
                'user',
                'location.city',
                'contracts' => function($q) {
                    $q->whereIn('status', ['active', 'renewed', 'draft', 'Active', 'Renewed', 'Draft'])
                      ->orderByRaw("FIELD(LOWER(status), 'active', 'renewed', 'draft')")
                      ->latest('id');
                }
            ])
            ->where(function($q) {
                $q->where('room_type', 'Virtual Office')
                  ->orWhereHas('contracts');
            })
            ->where(function($q) {
                $q->where('status', 'like', 'settlement%')
                  ->orWhere('status', 'like', 'pending%')
                  ->orWhereHas('contracts');
            });

        // Scope cabang (hanya berlaku jika user adalah admin cabang biasa)
        $this->applyLocationScope($query);

        // Catatan: sengaja TIDAK membatasi location_id untuk Superadmin / Finance
        // agar user finance/superadmin dapat mencari kontrak dari seluruh cabang
        // dan form akan otomatis menyesuaikan cabang begitu penyewa/kontrak dipilih.

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('order_id', 'like', "%{$search}%")
                  ->orWhere('id', $search)
                  ->orWhereHas('contracts', function ($cq) use ($search) {
                      $cq->where('contract_number', 'like', "%{$search}%")
                         ->orWhere('id', $search);
                  });
            });
        }

        // Prioritaskan transaksi yang memiliki kontrak aktif/renewed
        $limit = $request->filled('search') ? 100 : 50;

        $candidates = $query
            ->orderByRaw("CASE WHEN EXISTS (SELECT 1 FROM contracts WHERE contracts.transaction_id = transactions.id AND LOWER(contracts.status) IN ('active', 'renewed')) THEN 0 ELSE 1 END, transactions.id DESC")
            ->limit($limit)
            ->get()
            ->map(function ($trx) {
                $contract = $trx->contracts->first();

                // Hitung tanggal akhir sewa
                $endDate = null;
                if ($contract && $contract->end_date) {
                    $endDate = Carbon::parse($contract->end_date)->toDateString();
                } else {
                    $startDate = $trx->booking_date ? Carbon::parse($trx->booking_date) : now();
                    $bulan = $trx->bulan ?: 12;
                    $tahun = $trx->tahun ?: null;
                    $endDate = $tahun
                        ? $startDate->copy()->addYears($tahun)->subDay()->toDateString()
                        : $startDate->copy()->addMonths($bulan)->subDay()->toDateString();
                }

                return [
                    'transaction_id'   => $trx->id,
                    'contract_id'      => optional($contract)->id,
                    'contract_number'  => optional($contract)->contract_number,
                    'contract_status'  => optional($contract)->status,
                    'order_id'         => $trx->order_id,
                    'company_name'     => $trx->company_name ?: $trx->nama_lengkap,
                    'tenant_name'      => $trx->nama_lengkap,
                    'nik'              => $trx->nik,
                    'npwp'             => $trx->npwp,
                    'identity_type'    => $trx->identity_type ?: 'ktp',
                    'location_id'      => $trx->location_id,
                    'location_name'    => optional($trx->location)->name,
                    'building_address' => optional($trx->location)->address ?: config('company.full_address'),
                    'valid_until'      => $endDate,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $candidates,
        ]);
    }

    /**
     * API JSON: Dapatkan saran nomor surat baru untuk lokasi tertentu.
     */
    public function getSuggestedNumber(Request $request)
    {
        $locationId = $request->get('location_id');
        $location = null;

        if ($locationId) {
            $location = Location::find($locationId);
        } elseif (!$this->canBypassLocation()) {
            $location = Location::find(auth()->user()->location_id);
        }

        $nomor = SuratDomisili::generateNextNomorSurat($location);

        return response()->json([
            'success' => true,
            'suggested_nomor_surat' => $nomor,
        ]);
    }

    /**
     * Simpan surat domisili baru & generate PDF otomatis.
     */
    public function store(Request $request)
    {
        // Verifikasi hak akses cabang (IDOR Protection)
        $this->authorizeLocationId($request->location_id);

        $location = Location::with('city')->findOrFail($request->location_id);

        // Jika nomor surat kosong/tidak disertakan, auto-generate dari sistem
        if (!$request->filled('nomor_surat')) {
            $request->merge([
                'nomor_surat' => SuratDomisili::generateNextNomorSurat($location),
            ]);
        }

        $request->validate([
            'nomor_surat'        => 'required|string|max:100|unique:surat_domisilis,nomor_surat',
            'location_id'        => 'required|exists:locations,id',
            'company_name'       => 'required|string|max:255',
            'tenant_name'        => 'required|string|max:255',
            'position'           => 'nullable|string|max:100',
            'identity_type'      => 'nullable|in:ktp,sim,passport',
            'nik'                => 'nullable|string|max:50',
            'npwp'               => 'nullable|string|max:50',
            'building_address'   => 'required|string|max:1000',
            'issued_date'        => 'required|date',
            'valid_until'        => 'required|date',
            'transaction_id'     => 'nullable|exists:transactions,id',
            'contract_id'        => 'nullable|exists:contracts,id',
            'notes'              => 'nullable|string|max:1000',
        ]);

        try {
            DB::beginTransaction();

            $suratDomisili = SuratDomisili::create([
                'nomor_surat'        => trim($request->nomor_surat),
                'transaction_id'     => $request->transaction_id,
                'contract_id'        => $request->contract_id,
                'location_id'        => $location->id,
                'company_name'       => trim($request->company_name),
                'tenant_name'        => trim($request->tenant_name),
                'identity_type'      => $request->identity_type ?: 'ktp',
                'nik'                => $request->filled('nik') ? trim($request->nik) : null,
                'npwp'               => $request->filled('npwp') ? trim($request->npwp) : null,
                'position'           => $request->filled('position') ? trim($request->position) : 'Direktur/Penyewa',
                'building_address'   => trim($request->building_address),
                'issued_date'        => $request->issued_date,
                'valid_until'        => $request->valid_until,
                'signatory_name'     => config('company.director', 'Harris'),
                'signatory_position' => config('company.representative_title', 'Direktur'),
                'notes'              => $request->notes,
                'created_by'         => auth()->id(),
            ]);

            // Generate File PDF
            $pdf = Pdf::loadView('layouts.admin.exports.surat-domisili-pdf', [
                'suratDomisili' => $suratDomisili->load('location.city'),
            ])->setPaper('A4', 'portrait');

            $cleanNomor = preg_replace('/[^A-Za-z0-9\-]/', '-', $suratDomisili->nomor_surat);
            try {
                if (!Storage::disk('public')->exists('surat_domisili')) {
                    Storage::disk('public')->makeDirectory('surat_domisili');
                }
                Storage::disk('public')->put($filePath, $pdf->output());
                $suratDomisili->update([
                    'file_path' => $filePath,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Tidak dapat menyimpan file PDF ke disk storage: ' . $e->getMessage());
            }

            DB::commit();

            Log::info('Surat Domisili berhasil diterbitkan', [
                'id'          => $suratDomisili->id,
                'nomor_surat' => $suratDomisili->nomor_surat,
                'admin_id'    => auth()->id(),
                'location_id' => $location->id,
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success'      => true,
                    'message'      => 'Surat Keterangan Domisili berhasil dibuat.',
                    'id'           => $suratDomisili->id,
                    'download_url' => route('admin.surat-domisili.download', $suratDomisili),
                ]);
            }

            return redirect()->route('admin.surat-domisili.index')
                ->with('success', 'Surat Keterangan Domisili berhasil diterbitkan.');

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal menerbitkan Surat Domisili: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menerbitkan Surat Domisili: ' . $e->getMessage(),
                ], 500);
            }

            return back()->withInput()->with('error', 'Gagal menerbitkan Surat Domisili: ' . $e->getMessage());
        }
    }

    /**
     * Download / Stream file PDF Surat Domisili.
     */
    public function download(Request $request, SuratDomisili $suratDomisili)
    {
        // IDOR Protection: cegah akses admin cabang lain
        $this->authorizeLocationId($suratDomisili->location_id);

        $cleanNomor = preg_replace('/[^A-Za-z0-9\-]/', '-', $suratDomisili->nomor_surat);
        $filename = 'Surat-Domisili-' . $cleanNomor . '.pdf';
        $forceFresh = $request->boolean('fresh') || $request->boolean('regenerate');

        // 1. Jika file fisik tersimpan dan valid di storage (serta tidak dipaksa regenerate), kirimkan via response
        if (!$forceFresh && !empty($suratDomisili->file_path) && Storage::disk('public')->exists($suratDomisili->file_path)) {
            try {
                return Storage::disk('public')->response(
                    $suratDomisili->file_path,
                    $filename,
                    [
                        'Content-Type'        => 'application/pdf',
                        'Content-Disposition' => 'inline; filename="' . $filename . '"',
                    ]
                );
            } catch (\Throwable $e) {
                Log::warning('Gagal membaca response file fisik dari storage, beralih ke stream langsung: ' . $e->getMessage());
            }
        }

        // 2. Fallback Aman: Langsung stream PDF on-the-fly (bebas dari error file_size Flysystem)
        $pdf = Pdf::loadView('layouts.admin.exports.surat-domisili-pdf', [
            'suratDomisili' => $suratDomisili->load('location.city'),
        ])->setPaper('A4', 'portrait');

        // Coba simpan kembali ke disk untuk request berikutnya (bila izin folder sudah siap)
        try {
            if (!Storage::disk('public')->exists('surat_domisili')) {
                Storage::disk('public')->makeDirectory('surat_domisili');
            }
            $filePath = 'surat_domisili/' . $filename;
            Storage::disk('public')->put($filePath, $pdf->output());
            $suratDomisili->update(['file_path' => $filePath]);
        } catch (\Throwable $e) {
            // Abaikan jika izin folder belum siap
        }

        return $pdf->stream($filename);
    }

    /**
     * Hapus (soft-delete) surat domisili.
     */
    public function destroy(SuratDomisili $suratDomisili)
    {
        $this->authorizeLocationId($suratDomisili->location_id);

        try {
            // Hapus file fisik PDF jika ada
            if ($suratDomisili->file_path && Storage::disk('public')->exists($suratDomisili->file_path)) {
                Storage::disk('public')->delete($suratDomisili->file_path);
            }

            $suratDomisili->delete();

            return redirect()->route('admin.surat-domisili.index')
                ->with('success', 'Surat Keterangan Domisili berhasil dihapus.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menghapus surat domisili: ' . $e->getMessage());
        }
    }

    // ==========================================
    // PRIVATE HELPERS
    // ==========================================

    /**
     * Ambil daftar lokasi yang dapat diakses oleh user saat ini.
     */
    private function getAccessibleLocations()
    {
        if ($this->canBypassLocation()) {
            return Location::with('city')->where('is_active', true)->orderBy('name')->get();
        }

        $adminLocId = optional(auth()->user())->location_id;
        if (!$adminLocId) {
            return collect();
        }

        return Location::with('city')->where('id', $adminLocId)->get();
    }

    /**
     * Tentukan lokasi default untuk form.
     */
    private function getDefaultLocation($locations)
    {
        if (!$this->canBypassLocation()) {
            return $locations->first();
        }

        return $locations->first();
    }
}
