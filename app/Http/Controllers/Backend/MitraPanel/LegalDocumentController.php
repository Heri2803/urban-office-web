<?php

namespace App\Http\Controllers\Backend\MitraPanel;

use App\Http\Controllers\Controller;
use App\Models\Mitra;
use App\Models\MitraDocument;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LegalDocumentController extends Controller
{
    /**
     * Tampilkan Halaman PKS Kemitraan & Dokumen Legal Mitra
     */
    public function index(Request $request)
    {
        try {
            $user = auth()->user();
            $mitraId = $user->mitra_id;

            if (!$mitraId) {
                return redirect()->route('mitrapanel.dashboard')
                    ->with('error', 'User tidak terasosiasi dengan mitra');
            }

            $mitra = Mitra::with('locations')->find($mitraId);
            $revenueSharePct = (int) ($mitra->revenue_share ?? 70);

            // 1. Ambil Dokumen dari database
            $documents = MitraDocument::where('mitra_id', $mitraId)
                ->orderBy('created_at', 'desc')
                ->get();

            // Jika belum ada record dokumen di DB (awal implementasi), siapkan data default PKS resmi
            $pksUtama = $documents->where('type', 'pks_utama')->first();
            if (!$pksUtama) {
                $pksUtama = (object) [
                    'id' => 1,
                    'type' => 'pks_utama',
                    'title' => 'Perjanjian Kerja Sama Kemitraan Pengelolaan Ruang Serviced Office & Coworking',
                    'document_number' => 'PKS/UO-MTR/2024/008',
                    'start_date' => Carbon::create(2024, 8, 15),
                    'end_date' => Carbon::create(2029, 8, 14),
                    'status' => 'active',
                    'file_path' => null,
                    'description' => 'Perjanjian induk pengelolaan operasional properti gedung dan bagi hasil kemitraan.',
                ];
            }

            $addendums = $documents->where('type', 'addendum');
            if ($addendums->isEmpty()) {
                $addendums = collect([
                    (object) [
                        'id' => 2,
                        'type' => 'addendum',
                        'title' => 'Addendum II: Penambahan Ruang Meeting & Event Space',
                        'document_number' => 'ADD/UO-MTR/2026/002',
                        'start_date' => Carbon::create(2026, 1, 10),
                        'end_date' => Carbon::create(2029, 8, 14),
                        'status' => 'active',
                        'file_path' => null,
                        'description' => 'Perluasan area pengelolaan lantai 2 untuk kapasitas 2 Event Space dan penyesuaian operasional.',
                    ],
                    (object) [
                        'id' => 3,
                        'type' => 'addendum',
                        'title' => 'Addendum I: Penyesuaian Rekening Payout Mitra',
                        'document_number' => 'ADD/UO-MTR/2025/001',
                        'start_date' => Carbon::create(2025, 6, 5),
                        'end_date' => Carbon::create(2029, 8, 14),
                        'status' => 'active',
                        'file_path' => null,
                        'description' => 'Pembaruan data rekening pencairan bagi hasil ke rekening giro BCA mitra.',
                    ],
                ]);
            }

            // 2. Metrics Summary
            $startDate = Carbon::parse($pksUtama->start_date ?? now());
            $endDate = Carbon::parse($pksUtama->end_date ?? now()->addYears(5));
            $now = Carbon::now();
            $remainingYears = $now->diffInYears($endDate);
            $remainingMonths = $now->diffInMonths($endDate) % 12;

            $summary = [
                'pks_status' => 'Aktif & Sah',
                'pks_end_date' => $endDate->format('d M Y'),
                'duration_label' => '5 Tahun',
                'remaining_label' => "Sisa {$remainingYears} Tahun {$remainingMonths} Bulan",
                'revenue_share_pct' => $revenueSharePct,
                'total_documents' => 1 + $addendums->count(),
            ];

            return view('layouts.mitrapanel.pks', compact(
                'mitra',
                'pksUtama',
                'addendums',
                'summary'
            ));

        } catch (\Exception $e) {
            Log::error('Error in LegalDocumentController@index: ' . $e->getMessage());
            return redirect()->route('mitrapanel.dashboard')
                ->with('error', 'Terjadi kesalahan saat memuat dokumen PKS: ' . $e->getMessage());
        }
    }
}
