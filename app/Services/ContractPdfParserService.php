<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Location;
use App\Models\ServiceCategory;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class ContractPdfParserService
{
    protected array $indonesianMonths = [
        'januari'   => 1,
        'februari'  => 2,
        'maret'     => 3,
        'april'     => 4,
        'mei'       => 5,
        'juni'      => 6,
        'juli'      => 7,
        'agustus'   => 8,
        'september' => 9,
        'oktober'   => 10,
        'november'  => 11,
        'desember'  => 12,
    ];

    /**
     * Parse uploaded contract PDF and determine matching parent contract + match status.
     */
    public function parseAndMatch(UploadedFile|string $file): array
    {
        $data = $this->parse($file);

        $matchStatus = 'unmatched';
        $matchedParent = $data['matched_parent'] ?? null;

        if ($matchedParent) {
            $matchStatus = match ($matchedParent['match_type'] ?? '') {
                'contract_number' => 'matched_by_parent_ref',
                'nik'             => 'matched_by_nik',
                'company_name'    => 'matched_by_company',
                default           => 'matched',
            };
        }

        // Deteksi apakah dokumen ini duplikat dari kontrak yang sudah ada di database
        $duplicate = $this->detectDuplicateContract($data);

        return [
            'data'           => $data,
            'matched_parent' => $matchedParent,
            'match_status'   => $matchStatus,
            'duplicate'      => $duplicate,
        ];
    }

    /**
     * Alias for parse()
     */
    public function parsePdfFile(UploadedFile|string $file): array
    {
        return $this->parse($file);
    }

    /**
     * Alias for candidate parent searching / matching
     */
    public function findParentContractCandidates(array|string $query): array|Contract|null
    {
        if (is_array($query)) {
            return $this->matchParentContract($query);
        }
        return $this->searchCandidateParents($query);
    }

    /**
     * Parse uploaded PDF file into structured contract data.
     */
    public function parse(UploadedFile|string $file): array
    {
        $filePath = is_string($file) ? $file : $file->getRealPath();

        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);
        $rawText = $pdf->getText();

        // Normalisasi teks
        $text = preg_replace('/[ \t\x{00a0}]+/u', ' ', $rawText);
        $textSingleLine = preg_replace('/\s+/', ' ', $rawText);

        $parsed = [
            'raw_text_length'            => strlen($rawText),
            'contract_number'            => $this->extractContractNumber($text),
            'contract_date'              => $this->extractContractDate($text),
            'company_name'               => $this->extractCompanyName($textSingleLine),
            'entity_type'                => null,
            'nama_lengkap'               => $this->extractDirectorName($textSingleLine),
            'nik'                        => $this->extractNik($text),
            'identity_type'              => 'ktp',
            'address'                    => $this->extractAddress($textSingleLine),
            'bulan'                      => $this->extractDurationMonths($text),
            'tahun'                      => null,
            'start_date'                 => null,
            'end_date'                   => null,
            'gross_amount'               => $this->extractGrossAmount($text),
            'deposit'                    => $this->extractDeposit($text),
            'is_renewal'                 => false,
            'parent_contract_number_ref' => null,
            'parent_contract_date_ref'   => null,
            'location_id'                => $this->matchLocationId($text),
            'city_id'                    => null,
            'service_category_id'        => $this->matchServiceCategoryId($text),
            'status_pkp'                 => 'Non PKP',
            'matched_parent'             => null,
        ];

        // Format entity_type dari company_name
        if (!empty($parsed['company_name'])) {
            $parsed['entity_type'] = $this->detectEntityType($parsed['company_name']);
        }

        // Tanggal periode sewa (start & end)
        $dates = $this->extractPeriodDates($textSingleLine);
        if ($dates) {
            $parsed['start_date'] = $dates['start_date'];
            $parsed['end_date']   = $dates['end_date'];
        }

        // Tentukan apakah renewal berdasarkan deposit 0 atau teks referensi
        $renewalInfo = $this->detectRenewalInfo($textSingleLine, $parsed['deposit']);
        $parsed['is_renewal'] = $renewalInfo['is_renewal'];
        if ($renewalInfo['parent_contract_number_ref']) {
            $parsed['parent_contract_number_ref'] = $renewalInfo['parent_contract_number_ref'];
        }
        if ($renewalInfo['parent_contract_date_ref']) {
            $parsed['parent_contract_date_ref'] = $renewalInfo['parent_contract_date_ref'];
        }

        // Set city_id dari location jika ada
        if (!empty($parsed['location_id'])) {
            $loc = Location::find($parsed['location_id']);
            $parsed['city_id'] = $loc?->city_id;
        }

        // Lakukan pencocokan otomatis dengan kontrak induk jika ini renewal
        if ($parsed['is_renewal']) {
            $parsed['matched_parent'] = $this->matchParentContract($parsed);
        }

        return $parsed;
    }

    protected function extractContractNumber(string $text): ?string
    {
        if (preg_match('/Nomor\s*:\s*([^\r\n]+)/i', $text, $m)) {
            $no = trim($m[1]);
            // Bersihkan teks ekstra jika ada
            if (preg_match('/^([A-Za-z0-9\/\-\_\.\s]+?)(?:\s+Perjanjian|\s*$)/i', $no, $m2)) {
                return trim($m2[1]);
            }
            return $no;
        }
        return null;
    }

    protected function extractContractDate(string $text): ?string
    {
        // Cari pola tanggal dalam kurung, misal (28 - 09 - 2026)
        if (preg_match('/pada\s+hari\s+[A-Za-z]+\s+Tanggal\s+[^\r\n\(]+?\((\d{1,2})\s*-\s*(\d{1,2})\s*-\s*(\d{4})\)/iu', $text, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        if (preg_match('/\((\d{1,2})\s*-\s*(\d{1,2})\s*-\s*(\d{4})\)/', $text, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        return null;
    }

    protected function extractCompanyName(string $text): ?string
    {
        // Pola 1: 2. CV. BUANA INDONESIA SEJAHTERA suatu perseroan...
        if (preg_match('/2\.\s+([A-Z0-9\.\s]+?)\s+suatu\s+(?:perseroan|perusahaan|badan|koperasi)/iu', $text, $m)) {
            return trim(preg_replace('/\s+/', ' ', $m[1]));
        }

        // Pola 2: bertindak atas nama CV. BUANA INDONESIA SEJAHTERA (untuk selanjutnya
        if (preg_match('/bertindak\s+atas\s+nama\s+([A-Z0-9\.\s]+?)\s+\(untuk\s+selanjutnya/iu', $text, $m)) {
            return trim(preg_replace('/\s+/', ' ', $m[1]));
        }

        return null;
    }

    protected function detectEntityType(string $companyName): string
    {
        $upper = strtoupper(trim($companyName));

        if (str_starts_with($upper, 'PT PERORANGAN ') || str_starts_with($upper, 'PT. PERORANGAN ')) {
            return 'pt_perorangan';
        }
        if (str_starts_with($upper, 'PT ') || str_starts_with($upper, 'PT. ')) {
            return 'pt';
        }
        if (str_starts_with($upper, 'CV ') || str_starts_with($upper, 'CV. ')) {
            return 'cv';
        }
        if (str_starts_with($upper, 'KOPERASI ') || str_starts_with($upper, 'KOP. ')) {
            return 'koperasi';
        }
        if (str_starts_with($upper, 'PERSEKUTUAN PERDATA ')) {
            return 'persekutuan_perdata';
        }
        if (str_starts_with($upper, 'FIRMA ') || str_starts_with($upper, 'FA. ') || str_starts_with($upper, 'FA ')) {
            return 'firma';
        }

        return 'cv'; // default fallback
    }

    protected function extractDirectorName(string $text): ?string
    {
        if (preg_match('/diwakili\s+oleh\s+([A-Za-z\s\.\,\'\`]+?)\s+selaku\s+(?:Direktur|Kuasa|Pengurus|Penyewa|Manager)/iu', $text, $m)) {
            $name = trim(preg_replace('/\s+/', ' ', $m[1]));
            return rtrim($name, '.,');
        }
        return null;
    }

    protected function extractNik(string $text): ?string
    {
        if (preg_match('/dengan\s+NIK\s+(\d{16})/i', $text, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/NIK\s+(\d{10,20})/i', $text, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    protected function extractAddress(string $text): ?string
    {
        if (preg_match('/yang\s+beralamat\s+di\s+([^\r\n]+?)\s+dengan\s+NIK/iu', $text, $m)) {
            return trim(preg_replace('/\s+/', ' ', $m[1]));
        }
        return null;
    }

    protected function extractDurationMonths(string $text): ?int
    {
        if (preg_match('/jangka\s+waktu\s+(\d+)\s*\([^\)]+\)\s*bulan/i', $text, $m)) {
            return (int) $m[1];
        }
        return 12; // default
    }

    protected function extractPeriodDates(string $text): ?array
    {
        // terhitung sejak tanggal 1 November 2026 – 31 Oktober 2027
        if (preg_match('/terhitung\s+sejak\s+tanggal\s+([0-9\sA-Za-z]+?)\s*[–\-\—]\s*([0-9\sA-Za-z]+)/iu', $text, $m)) {
            $startStr = trim($m[1]);
            $endStr   = trim($m[2]);

            // Bersihkan teks ekstra dari endStr jika terambil angka halaman
            if (preg_match('/^([0-9]+\s+[A-Za-z]+\s+[0-9]{4})/u', $endStr, $me)) {
                $endStr = $me[1];
            }

            $startDate = $this->parseIndonesianDate($startStr);
            $endDate   = $this->parseIndonesianDate($endStr);

            if ($startDate && $endDate) {
                return [
                    'start_date' => $startDate,
                    'end_date'   => $endDate,
                ];
            }
        }
        return null;
    }

    protected function parseIndonesianDate(string $str): ?string
    {
        $str = trim(strtolower($str));
        if (preg_match('/^(\d{1,2})\s+([a-z]+)\s+(\d{4})$/', $str, $m)) {
            $day   = (int) $m[1];
            $month = $this->indonesianMonths[$m[2]] ?? null;
            $year  = (int) $m[3];

            if ($month) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }
        return null;
    }

    protected function extractGrossAmount(string $text): ?int
    {
        if (preg_match('/Uang\s+Layanan.*?sebesar\s+Rp\.?\s*([0-9\.\,]+)/is', $text, $m)) {
            $val = preg_replace('/[^0-9]/', '', $m[1]);
            return (int) $val;
        }
        return null;
    }

    protected function extractDeposit(string $text): int
    {
        // 1. Cek nominal setelah kalimat "Uang Jaminan sebesar Rp..."
        if (preg_match('/(?:4\.5\.1|Uang\s+Jaminan).*?sebesar\s+Rp\.?\s*([0-9\.\,]+)/is', $text, $m)) {
            $val = preg_replace('/[^0-9]/', '', $m[1]);
            return (int) $val;
        }

        // 2. Cek jika tertulis eksplisit "nol rupiah"
        if (preg_match('/Uang\s+Jaminan.*?nol\s+rupiah/is', $text)) {
            return 0;
        }

        return 0;
    }

    protected function detectRenewalInfo(string $text, int $deposit): array
    {
        $isRenewal = false;
        $parentNumber = null;
        $parentDate = null;

        // Jika deposit 0 rupiah -> kemungkinan besar perpanjangan
        if ($deposit === 0) {
            $isRenewal = true;
        }

        // Cek klausul Pasal 4.5.1 apakah ada keterangan referensi kontrak induk
        if (preg_match('/4\.5\.1[^\.]*?(?:telah\s+dibayarkan|berdasarkan\s+Perjanjian).*?Nomor\s*:\s*([A-Za-z0-9\/\-\_\.\s]+?)(?:[\.\,]|\s+pada\s+tanggal)/i', $text, $m)) {
            $parentNumber = trim($m[1]);
            $isRenewal = true;
        }

        // Cek jika ada tanggal kontrak induk di klausul deposit
        if (preg_match('/4\.5\.1[^\.]*?pada\s+tanggal\s+([0-9]+\s+[A-Za-z]+\s+[0-9]{4})/i', $text, $m)) {
            $parentDate = $this->parseIndonesianDate($m[1]);
            $isRenewal = true;
        }

        // Cek jika teks dokumen memiliki kata Addendum atau Perpanjangan di judul
        if (preg_match('/Perjanjian\s+Perpanjangan/i', $text) || preg_match('/Addendum/i', $text)) {
            $isRenewal = true;
        }

        return [
            'is_renewal'                 => $isRenewal,
            'parent_contract_number_ref' => $parentNumber,
            'parent_contract_date_ref'   => $parentDate,
        ];
    }

    protected function matchLocationId(string $text): ?int
    {
        $locations = Location::all();
        foreach ($locations as $loc) {
            $locAddress = strtolower($loc->address ?? '');
            $locName    = strtolower($loc->name ?? '');

            if (str_contains(strtolower($text), 'soekarno') || str_contains(strtolower($text), 'kedung baruk')) {
                // Menunjuk ke Surabaya Merr jika ada
                $merr = $locations->first(fn($l) => str_contains(strtolower($l->name), 'merr') || str_contains(strtolower($l->address), 'soekarno'));
                if ($merr) return $merr->id;
            }

            if (!empty($locName) && str_contains(strtolower($text), $locName)) {
                return $loc->id;
            }
        }
        return null;
    }

    protected function matchServiceCategoryId(string $text): ?int
    {
        // Hanya cocokkan jika nama paket spesifik tertulis di dokumen
        $specificPackages = ['Starter', 'Luxury', 'Priority', 'Empire', 'Executive', 'Premiere'];

        $categories = ServiceCategory::whereIn('name', $specificPackages)->get();

        foreach ($categories as $cat) {
            $pattern = '/\b' . preg_quote($cat->name, '/') . '\b/i';
            if (preg_match($pattern, $text)) {
                return $cat->id;
            }
        }

        // Jika tidak tercantum spesifik di dokumen, biarkan kosong agar admin memilih manual
        return null;
    }

    /**
     * Cascading matching untuk mencari kontrak induk:
     * 1. Nomor Kontrak Induk Ref
     * 2. NIK Direktur
     * 3. Nama Perusahaan (Fuzzy matching similarity >= 85%)
     */
    public function matchParentContract(array $parsedData): ?array
    {
        // Tier 1: Cari by parent_contract_number_ref
        if (!empty($parsedData['parent_contract_number_ref'])) {
            $contract = Contract::with('transaction')
                ->where('contract_number', $parsedData['parent_contract_number_ref'])
                ->first();

            if ($contract) {
                return $this->formatMatchedParent($contract, 'contract_number', 100);
            }
        }

        // Tier 2: Cari by NIK
        if (!empty($parsedData['nik'])) {
            $contract = Contract::with('transaction')
                ->whereHas('transaction', function ($q) use ($parsedData) {
                    $q->where('nik', $parsedData['nik']);
                })
                ->orderBy('created_at', 'desc')
                ->first();

            if ($contract) {
                return $this->formatMatchedParent($contract, 'nik', 100);
            }
        }

        // Tier 3: Cari by Nama Perusahaan (Fuzzy matching >= 85%)
        if (!empty($parsedData['company_name'])) {
            $cleanInput = $this->cleanCompanyName($parsedData['company_name']);
            $allContracts = Contract::with('transaction')->latest()->get();

            $bestMatch = null;
            $highestScore = 0;

            foreach ($allContracts as $c) {
                $rawCName = $c->transaction?->company_name ?? '';
                if (empty($rawCName)) continue;

                $cleanC = $this->cleanCompanyName($rawCName);
                similar_text($cleanInput, $cleanC, $percent);

                if ($percent > $highestScore) {
                    $highestScore = $percent;
                    $bestMatch = $c;
                }
            }

            if ($bestMatch && $highestScore >= 85) {
                return $this->formatMatchedParent($bestMatch, 'company_name', (int) round($highestScore));
            }
        }

        return null;
    }

    protected function cleanCompanyName(string $name): string
    {
        $name = strtolower($name);
        // Hapus jenis badan usaha
        $name = preg_replace('/\b(pt|cv|fa|firma|koperasi|perseroan|terbatas|tbk)\b/i', '', $name);
        // Hapus tanda baca dan spasi
        $name = preg_replace('/[^a-z0-9]/', '', $name);
        return trim($name);
    }

    protected function formatMatchedParent(Contract $contract, string $matchType, int $confidence): array
    {
        return [
            'id'              => $contract->id,
            'contract_number' => $contract->contract_number ?? ('#' . $contract->id),
            'company_name'    => $contract->transaction?->company_name ?? '-',
            'nama_lengkap'    => $contract->transaction?->nama_lengkap ?? '-',
            'start_date'      => $contract->formatted_start_date ?? '-',
            'end_date'        => $contract->formatted_end_date ?? '-',
            'deposit'         => (int) ($contract->transaction?->deposit ?? 0),
            'match_type'      => $matchType,
            'confidence'      => $confidence,
        ];
    }

    /**
     * Search candidate parent contracts by query (contract number, company name, director, NIK).
     * Includes exact/partial matches and fuzzy matches on company name.
     */
    public function searchCandidateParents(string $query, int $limit = 15, ?string $type = null, ?int $locationId = null): array
    {
        $cleanQuery = trim($query);
        if (strlen($cleanQuery) < 2) {
            return [];
        }

        // Cari direct LIKE di Contract & Transaction (terisolasi per cabang jika $locationId diset)
        $directMatches = Contract::with(['transaction.user', 'transaction.location'])
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($locationId !== null, fn ($q) => $q->whereHas('transaction', fn ($tq) => $tq->where('location_id', $locationId)))
            ->where(function ($q) use ($cleanQuery) {
                $q->where('contract_number', 'LIKE', "%{$cleanQuery}%")
                  ->orWhereHas('transaction', function ($tq) use ($cleanQuery) {
                      $tq->where('company_name', 'LIKE', "%{$cleanQuery}%")
                         ->orWhere('nama_lengkap', 'LIKE', "%{$cleanQuery}%")
                         ->orWhere('nik', 'LIKE', "%{$cleanQuery}%");
                  });
            })
            ->latest('contract_date')
            ->limit($limit)
            ->get();

        $results = [];
        $matchedIds = [];

        $formatCandidate = function (Contract $contract, string $matchType): array {
            $snap = is_array($contract->po_snapshot) ? $contract->po_snapshot : [];
            $party = $snap['party'] ?? [];
            $latestEndDate = $contract->end_date;
            if ($contract->type === 'Private Office') {
                $latestAddendum = $contract->addendums()
                    ->whereIn('status', ['active', 'renewed', 'expired'])
                    ->orderByDesc('addendum_order')
                    ->orderByDesc('id')
                    ->first();
                if ($latestAddendum && $latestAddendum->end_date) {
                    $latestEndDate = $latestAddendum->end_date;
                }
            }
            $nextStartIso = $latestEndDate ? \Carbon\Carbon::parse($latestEndDate)->addDay()->toDateString() : null;

            return [
                'id'                      => $contract->id,
                'type'                    => $contract->type,
                'contract_number'         => $contract->contract_number ?? ('#' . $contract->id),
                'status'                  => $contract->status,
                'company_name'            => $party['company_name'] ?? $contract->transaction?->company_name ?? '-',
                'nama_lengkap'            => $party['nama_lengkap'] ?? $contract->transaction?->nama_lengkap ?? '-',
                'email'                   => $party['email'] ?? $contract->transaction?->email ?? '',
                'phone'                   => $party['phone'] ?? $contract->transaction?->phone ?? '',
                'entity_type'             => $party['entity_type'] ?? $contract->transaction?->entity_type ?? '',
                'business_field'          => $party['business_field'] ?? $contract->transaction?->business_field ?? '',
                'company_address'         => $party['company_address'] ?? $contract->transaction?->company_address ?? '',
                'representative_position' => $party['representative_position'] ?? '',
                'nik'                     => $party['nik'] ?? $contract->transaction?->nik ?? '-',
                'npwp'                    => $party['npwp'] ?? $contract->transaction?->npwp ?? '',
                'city_id'                 => $contract->transaction?->city_id ?? $contract->transaction?->location?->city_id,
                'location_id'             => $snap['location']['id'] ?? $contract->transaction?->location_id,
                'room_id'                 => $snap['room']['id'] ?? $contract->transaction?->room_id,
                'contract_date'           => $contract->contract_date?->format('d/m/Y') ?? '-',
                'start_date'              => $contract->formatted_start_date ?? ($contract->start_date?->format('d/m/Y') ?? '-'),
                'end_date'                => $latestEndDate ? \Carbon\Carbon::parse($latestEndDate)->format('d/m/Y') : ($contract->formatted_end_date ?? '-'),
                'end_date_iso'            => $latestEndDate ? \Carbon\Carbon::parse($latestEndDate)->toDateString() : null,
                'next_start_date_iso'     => $nextStartIso,
                'deposit'                 => (int) ($contract->transaction?->deposit ?? 0),
                'is_renewal'              => (bool) $contract->is_renewal,
                'match_type'              => $matchType,
            ];
        };

        foreach ($directMatches as $contract) {
            $matchedIds[] = $contract->id;
            $results[] = $formatCandidate($contract, 'exact_partial');
        }

        // Jika hasil masih sedikit (< limit), coba fuzzy search pada nama perusahaan
        if (count($results) < $limit) {
            $normalizedSearch = $this->cleanCompanyName($cleanQuery);
            if (strlen($normalizedSearch) >= 3) {
                $allOtherContracts = Contract::with(['transaction.location'])
                    ->when($type, fn ($q) => $q->where('type', $type))
                    ->when($locationId !== null, fn ($q) => $q->whereHas('transaction', fn ($tq) => $tq->where('location_id', $locationId)))
                    ->whereNotIn('id', $matchedIds)
                    ->latest('contract_date')
                    ->limit(50)
                    ->get();

                $fuzzyCandidates = [];
                $searchLen = strlen($normalizedSearch);

                foreach ($allOtherContracts as $c) {
                    $cName = $c->transaction?->company_name ?? '';
                    if (empty($cName)) continue;

                    $normC = $this->cleanCompanyName($cName);
                    similar_text($normalizedSearch, $normC, $fullScore);
                    $bestScore = $fullScore;

                    // Pecah nama perusahaan menjadi kata-kata terpisah untuk mendeteksi typo per kata
                    $words = preg_split('/[\s\.\,\-]+/', strtolower($cName), -1, PREG_SPLIT_NO_EMPTY);
                    foreach ($words as $w) {
                        $cleanW = preg_replace('/[^a-z0-9]/', '', $w);
                        if (strlen($cleanW) < 3) continue;

                        similar_text($normalizedSearch, $cleanW, $wordScore);
                        if ($wordScore > $bestScore) {
                            $bestScore = $wordScore;
                        }

                        // Levenshtein distance fallback untuk typo 1-2 huruf
                        if ($searchLen >= 4 && strlen($cleanW) >= 4) {
                            $lev = levenshtein($normalizedSearch, $cleanW);
                            if ($lev <= 2) {
                                $levScore = 100 - ($lev * 12);
                                if ($levScore > $bestScore) {
                                    $bestScore = $levScore;
                                }
                            }
                        }
                    }

                    if ($bestScore >= 70) {
                        $fuzzyCandidates[] = [
                            'contract' => $c,
                            'score'    => $bestScore,
                        ];
                    }
                }

                usort($fuzzyCandidates, fn($a, $b) => $b['score'] <=> $a['score']);

                foreach ($fuzzyCandidates as $fc) {
                    if (count($results) >= $limit) break;
                    $c = $fc['contract'];
                    $results[] = $formatCandidate($c, 'fuzzy (' . round($fc['score']) . '%)');
                }
            }
        }

        return $results;
    }

    /**
     * Deteksi apakah file kontrak yang diunggah / data yang diinput sudah pernah terdaftar di database
     * baik yang sudah berstatus aktif (sudah digenerate) maupun draft (baru dibuat manual).
     */
    public function detectDuplicateContract(array $data): ?array
    {
        $contractNumber = trim($data['contract_number'] ?? '');
        $companyName    = trim($data['company_name'] ?? '');
        $nik            = trim($data['nik'] ?? '');
        $startDate      = $data['start_date'] ?? $data['booking_date'] ?? null;
        $contractDate   = $data['contract_date'] ?? null;

        // Tier 1: Pencocokan Nomor Kontrak Persis (Exact match pada contract_number)
        if (!empty($contractNumber) && strlen($contractNumber) >= 5) {
            $normalizedNumber = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($contractNumber));

            $exactContract = Contract::with(['transaction', 'invoice'])
                ->whereNotNull('contract_number')
                ->where(function ($q) use ($contractNumber, $normalizedNumber) {
                    $q->where('contract_number', $contractNumber)
                      ->orWhereRaw("LOWER(REPLACE(REPLACE(REPLACE(contract_number, '/', ''), '-', ''), ' ', '')) = ?", [$normalizedNumber]);
                })
                ->latest('id')
                ->first();

            if ($exactContract) {
                return $this->formatDuplicateResult(
                    $exactContract,
                    'contract_number',
                    'Nomor kontrak identik dengan yang sudah terdaftar di sistem (' . $exactContract->contract_number . ')',
                    100
                );
            }
        }

        // Tier 2: Pencocokan NIK Direktur + Periode Tanggal Sewa / Tanggal Kontrak
        // Jika kedua pihak mencantumkan nama perusahaan yang jelas berbeda (<85%), jangan blokir (1 direktur bisa punya >1 PT).
        $cleanNik = preg_replace('/[^0-9]/', '', $nik);
        $normInputComp = !empty($companyName) ? $this->cleanCompanyName($companyName) : '';
        $failedStatuses = ['expire', 'cancel', 'deny', 'failed', 'expired'];
        if (!empty($cleanNik) && strlen($cleanNik) >= 10 && ($startDate || $contractDate)) {
            $nikQuery = Contract::with(['transaction', 'invoice'])
                ->where('type', 'Virtual Office')
                ->where('status', '!=', 'terminated')
                ->whereHas('transaction', function ($q) use ($cleanNik, $failedStatuses) {
                    $q->whereRaw("REPLACE(nik, ' ', '') = ?", [$cleanNik])
                      ->whereNotIn('status', $failedStatuses);
                });

            if ($startDate) {
                $nikQuery->whereDate('start_date', $startDate);
            } elseif ($contractDate) {
                $nikQuery->whereDate('contract_date', $contractDate);
            }

            $nikContracts = $nikQuery->latest('id')->get();

            foreach ($nikContracts as $nikContract) {
                if ($this->isDistinctCompanyName($normInputComp, $nikContract->transaction?->company_name ?? '')) {
                    continue;
                }

                return $this->formatDuplicateResult(
                    $nikContract,
                    'nik_period',
                    'NIK Direktur (' . $cleanNik . ') dan periode sewa identik dengan kontrak yang sudah ada',
                    95
                );
            }

            // Cek pada tabel Transaction jika belum memiliki relasi Contract
            $rawTxQuery = \App\Models\Transaction::with(['invoice', 'contract'])
                ->where('room_type', 'Virtual Office')
                ->whereNotIn('status', $failedStatuses)
                ->whereRaw("REPLACE(nik, ' ', '') = ?", [$cleanNik]);

            if ($startDate) {
                $rawTxQuery->where(function ($q) use ($startDate) {
                    $q->whereDate('booking_date', $startDate)
                      ->orWhereDate('contract_date', $startDate);
                });
            } elseif ($contractDate) {
                $rawTxQuery->whereDate('contract_date', $contractDate);
            }

            $txDuplicates = $rawTxQuery->latest('id')->get();
            foreach ($txDuplicates as $txDuplicate) {
                if ($this->isDistinctCompanyName($normInputComp, $txDuplicate->company_name ?? '')) {
                    continue;
                }

                return $this->formatDuplicateTransactionResult(
                    $txDuplicate,
                    'nik_period',
                    'NIK Direktur (' . $cleanNik . ') dan tanggal mulai terdaftar pada transaksi invoice yang sudah ada',
                    90
                );
            }
        }

        // Tier 3: Pencocokan Nama Perusahaan (Fuzzy / Similar >= 85%) + Periode Tanggal Sewa
        if (!empty($companyName) && strlen($companyName) >= 4 && ($startDate || $contractDate)) {
            if (strlen($normInputComp) >= 3) {
                $candidateQuery = Contract::with(['transaction', 'invoice'])
                    ->where('type', 'Virtual Office')
                    ->where('status', '!=', 'terminated')
                    ->whereHas('transaction', fn ($q) => $q->whereNotIn('status', $failedStatuses));
                if ($startDate) {
                    $candidateQuery->whereDate('start_date', $startDate);
                } else {
                    $candidateQuery->whereDate('contract_date', $contractDate);
                }

                $candidates = $candidateQuery->latest('id')->get();
                foreach ($candidates as $candidate) {
                    $cComp = $candidate->transaction?->company_name ?? '';
                    if (empty($cComp)) continue;

                    $normCandidateComp = $this->cleanCompanyName($cComp);
                    if (strlen($normCandidateComp) < 3) continue;
                    similar_text($normInputComp, $normCandidateComp, $simPercent);

                    if ($simPercent >= 85) {
                        return $this->formatDuplicateResult(
                            $candidate,
                            'company_period',
                            'Nama perusahaan (' . $cComp . ') dan periode sewa cocok dengan kemiripan ' . round($simPercent) . '%',
                            round($simPercent)
                        );
                    }
                }

                // Cek kandidat transaksi langsung
                $candidateTxQuery = \App\Models\Transaction::with(['invoice', 'contract'])
                    ->where('room_type', 'Virtual Office')
                    ->whereNotIn('status', $failedStatuses);
                if ($startDate) {
                    $candidateTxQuery->where(function ($q) use ($startDate) {
                        $q->whereDate('booking_date', $startDate)
                          ->orWhereDate('contract_date', $startDate);
                    });
                } else {
                    $candidateTxQuery->whereDate('contract_date', $contractDate);
                }

                $txCandidates = $candidateTxQuery->latest('id')->get();
                foreach ($txCandidates as $txCandidate) {
                    $txComp = $txCandidate->company_name ?? '';
                    if (empty($txComp)) continue;

                    $normTxComp = $this->cleanCompanyName($txComp);
                    if (strlen($normTxComp) < 3) continue;
                    similar_text($normInputComp, $normTxComp, $simPercent);

                    if ($simPercent >= 85) {
                        return $this->formatDuplicateTransactionResult(
                            $txCandidate,
                            'company_period',
                            'Nama perusahaan (' . $txComp . ') dan tanggal mulai cocok dengan transaksi invoice yang sudah ada (' . round($simPercent) . '%)',
                            round($simPercent)
                        );
                    }
                }
            }
        }

        return null;
    }

    protected function isDistinctCompanyName(string $normInputComp, string $existingCompany): bool
    {
        if ($normInputComp === '' || trim($existingCompany) === '') {
            return false;
        }

        $normExisting = $this->cleanCompanyName($existingCompany);
        if (strlen($normInputComp) < 3 || strlen($normExisting) < 3) {
            return false;
        }

        similar_text($normInputComp, $normExisting, $simPercent);

        return $simPercent < 85;
    }

    /**
     * Format data kontrak yang terdeteksi duplikat untuk respons JSON.
     */
    protected function formatDuplicateResult(Contract $contract, string $tier, string $reason, float|int $confidence): array
    {
        $invoice     = $contract->invoice;
        $transaction = $contract->transaction;

        $hasFile = !empty($contract->file_path) || !empty($contract->ematerai_pdf_path);
        $downloadUrl = $hasFile ? route('admin.contracts.download', $contract->id) : null;
        $invoiceUrl  = $invoice ? route('admin.invoices.show', $invoice->id) : null;

        $statusLabel = match ($contract->status) {
            'draft'      => 'Draft (Belum Digenerate)',
            'active'     => 'Aktif (Sudah Digenerate)',
            'renewed'    => 'Sudah Diperpanjang',
            'terminated' => 'Dibatalkan / Dihentikan',
            default      => ucfirst($contract->status ?? 'Draft'),
        };

        return [
            'is_duplicate'        => true,
            'source'              => 'contract',
            'contract_id'         => $contract->id,
            'contract_number'     => $contract->contract_number ?? ('#' . $contract->id),
            'invoice_id'          => $invoice?->id,
            'invoice_number'      => $invoice?->invoice_number ?? '-',
            'order_id'            => $transaction?->order_id ?? '-',
            'status'              => $contract->status ?? 'draft',
            'status_label'        => $statusLabel,
            'company_name'        => $transaction?->company_name ?? '-',
            'nama_lengkap'        => $transaction?->nama_lengkap ?? '-',
            'nik'                 => $transaction?->nik ?? '-',
            'start_date'          => $contract->formatted_start_date ?? ($contract->start_date?->format('d/m/Y') ?? '-'),
            'end_date'            => $contract->formatted_end_date ?? ($contract->end_date?->format('d/m/Y') ?? '-'),
            'contract_date'       => $contract->contract_date?->format('d/m/Y') ?? '-',
            'gross_amount'        => (int) ($transaction?->gross_amount ?? 0),
            'match_tier'          => $tier,
            'match_reason'        => $reason,
            'confidence'          => $confidence,
            'download_url'        => $downloadUrl,
            'invoice_url'         => $invoiceUrl,
            'created_at'          => $contract->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    }

    /**
     * Format transaksi yang terdeteksi duplikat (jika belum ada record contract tersimpan).
     */
    protected function formatDuplicateTransactionResult(\App\Models\Transaction $transaction, string $tier, string $reason, float|int $confidence): array
    {
        $invoice    = $transaction->invoice;
        $invoiceUrl = $invoice ? route('admin.invoices.show', $invoice->id) : null;

        return [
            'is_duplicate'        => true,
            'source'              => 'transaction',
            'contract_id'         => null,
            'contract_number'     => '-',
            'invoice_id'          => $invoice?->id,
            'invoice_number'      => $invoice?->invoice_number ?? '-',
            'order_id'            => $transaction->order_id ?? '-',
            'status'              => $transaction->status ?? 'pending',
            'status_label'        => 'Transaksi ' . ucfirst($transaction->status ?? 'pending') . ' (Invoice Dibuat)',
            'company_name'        => $transaction->company_name ?? '-',
            'nama_lengkap'        => $transaction->nama_lengkap ?? '-',
            'nik'                 => $transaction->nik ?? '-',
            'start_date'          => $transaction->booking_date ? Carbon::parse($transaction->booking_date)->format('d/m/Y') : '-',
            'end_date'            => '-',
            'contract_date'       => $transaction->contract_date ? Carbon::parse($transaction->contract_date)->format('d/m/Y') : '-',
            'gross_amount'        => (int) ($transaction->gross_amount ?? 0),
            'match_tier'          => $tier,
            'match_reason'        => $reason,
            'confidence'          => $confidence,
            'download_url'        => null,
            'invoice_url'         => $invoiceUrl,
            'created_at'          => $transaction->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    }
}
