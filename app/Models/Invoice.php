<?php
namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'transaction_id',
        'status',
        'created_by',
        'settlement_request_status',
        'settlement_requested_by',
        'settlement_processed_by',
        'settlement_request_notes',
        'settlement_payment_proof',
        'settlement_rejection_reason'
    ];

    protected $casts = [
        'status' => 'string',
        'contract_preview' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $hidden = ['contract_preview'];

    protected $appends = [
        'status_badge',
        'formatted_total',
        'formatted_date',
        'creator_name',
    ];
    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    /**
     * Relasi ke transaksi (invoice milik satu transaksi)
     */
    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    /**
     * Relasi ke user yang membuat invoice (admin)
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke user yang mengajukan settlement (admin)
     */
    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'settlement_requested_by');
    }

    /**
     * Relasi ke user yang menyetujui/menolak (finance)
     */
    public function processedBy()
    {
        return $this->belongsTo(User::class, 'settlement_processed_by');
    }

    /**
     * Cek apakah invoice manual
     */
    public function isManual(): bool
    {
        return str_starts_with($this->invoice_number, 'MANUAL') || optional($this->transaction)->payment_type === 'manual';
    }

    public function scopeVisibleSettlementRequests($query)
    {
        $query->whereNotNull('settlement_request_status');
        if (Schema::hasColumn('invoices', 'contract_preview')) {
            $query->where(function ($query) {
                $query->where('settlement_request_status', '!=', 'pending')
                    ->orWhereNull('contract_preview')
                    ->orWhereNotNull('contract_preview->settlement_request_id');
            });
        }

        return $query;
    }

    /**
     * Cek apakah invoice dari klaim bonus meeting room
     */
    public function isBonus(): bool
    {
        return str_starts_with($this->invoice_number, 'BONUS') || optional($this->transaction)->payment_type === 'bonus';
    }

    /**
     * Relasi ke contract
     */
    public function contract()
    {
        return $this->hasOne(Contract::class, 'invoice_id');
    }

    public function affiliateCommission()
    {
        return $this->hasOne(AffiliateCommission::class, 'invoice_id');
    }

    // =========================================================
    // BOOT METHOD
    // =========================================================

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($invoice) {
            if ($invoice->transaction && !$invoice->status) {
                $invoice->status = $invoice->transaction->status;
            }
        });
    }

    // =========================================================
    // METHODS - FORMAT INVOICE NUMBER (DENGAN ORDER_ID)
    // =========================================================

    /**
     * Generate nomor invoice baru
     * Format: {order_id}/{room_code}/{YYYYMMDD}/{URUTAN}/{YYYY}
     * Contoh: ORDER-0YHM2I39WH-1773037446/VO/20240315/660/2026
     * 
     * MODIFIKASI:
     * - URUTAN dimulai dari 660 (bukan 001)
     * - Menambahkan tahun di akhir format
     */
    public static function generateNumber($transaction)
    {
        // 1. Ambil order_id dari transaksi
        $orderId = $transaction->order_id;
        
        // 2. Dapatkan kode room type
        $roomCode = self::getRoomTypeCode($transaction->room_type);
        
        // 3. Format tanggal: YYYYMMDD
        $date = date('Ymd');
        
        // 4. Tahun sekarang
        $year = date('Y');
        
        // 5. Hitung nomor urut (acuan awal 660, mulai dari 661, 662, dst)
        $sequence = self::getNextSequence($year);
        
        // 6. Format nomor invoice: {order_id}/{room_code}/{YYYYMMDD}/{URUTAN}/{YYYY}
        return $orderId . '/' . $roomCode . '/' . $date . '/' . str_pad($sequence, 3, '0', STR_PAD_LEFT) . '/' . $year;
    }

    /**
     * Dapatkan kode untuk room type
     */
    private static function getRoomTypeCode($roomType)
    {
        $codes = [
            'Virtual Office' => 'VO',
            'Private Office' => 'PO',
            'Meeting Room' => 'MR',
            'Coworking Space' => 'CS',
            'Sharing Room' => 'SR',
            'Event Space' => 'ES',
            'Daily Office' => 'DO',
            'Training Room' => 'TR',
            'Layanan Legalitas' => 'LEG',
        ];

        return $codes[$roomType] ?? 'INV';
    }

    /**
     * Dapatkan nomor urut berikutnya dengan acuan awal 660:
     * - 660 adalah nomor acuan awal (referensi)
     * - Nomor invoice pertama yang dibuat dimulai dari 661
     * - Setiap invoice berikutnya akan berurutan (662, 663, 664, dst)
     */
    public static function getNextSequence($year = null)
    {
        // Jika parameter bukan 4-digit tahun numerik valid, gunakan tahun saat ini
        if (!$year || !is_numeric($year) || strlen((string)$year) !== 4) {
            $year = date('Y');
        }

        // 1. Cari nomor urut terbesar dari invoice di tahun tersebut (.../{urutan}/{tahun})
        $maxSequence = self::where('invoice_number', 'like', "%/{$year}")
            ->selectRaw("MAX(CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(invoice_number, '/', -2), '/', 1) AS UNSIGNED)) as max_seq")
            ->value('max_seq');

        // 2. Jika belum ada invoice di tahun ini, cek secara global agar nomor urut terus berlanjut
        if (!$maxSequence) {
            $globalMax = self::whereRaw("invoice_number REGEXP '/[0-9]+/[0-9]{4}$'")
                ->selectRaw("MAX(CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(invoice_number, '/', -2), '/', 1) AS UNSIGNED)) as max_seq")
                ->value('max_seq');
            $maxSequence = $globalMax;
        }

        // 3. Jika sequence ditemukan dan >= 660, lanjutkan urutan (+1)
        if ($maxSequence && (int) $maxSequence >= 660) {
            return (int) $maxSequence + 1;
        }

        // 4. Jika belum ada invoice atau di bawah acuan 660, mulai dari 661
        return 661;
    }

    /**
     * Self-healing backend: Otomatis mendeteksi dan memperbaiki nomor invoice yang terdampak bug 660
     * langsung dari backend tanpa perlu menjalankan migrasi / perintah terminal di server production.
     */
    public static function autoRepairBuggedSequences(): void
    {
        try {
            // 1. Cek secara cepat apakah ada invoice dengan sequence bug 660/661
            $hasBugged = self::whereRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(invoice_number, '/', -2), '/', 1) AS UNSIGNED) IN (660, 661)")
                ->exists();

            if (!$hasBugged) {
                return;
            }

            // 2. Ambil semua invoice yang terdampak bug secara urut ID
            $buggedInvoices = self::whereRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(invoice_number, '/', -2), '/', 1) AS UNSIGNED) IN (660, 661)")
                ->orderBy('id', 'asc')
                ->get();

            // 3. Cari sequence tertinggi di database di luar 660 dan 661 (misalnya 1214 di production)
            $maxBeforeBug = self::whereRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(invoice_number, '/', -2), '/', 1) AS UNSIGNED) NOT IN (660, 661)")
                ->selectRaw("MAX(CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(invoice_number, '/', -2), '/', 1) AS UNSIGNED)) as max_seq")
                ->value('max_seq');

            // Jika ada sequence sebelum bug (misal 1214), mulai dari 1214 + 1 = 1215.
            // Jika tidak ada nomor sebelumnya, fallback ke 1215
            $startFrom = ($maxBeforeBug && (int) $maxBeforeBug >= 660)
                ? ((int) $maxBeforeBug + 1)
                : 1215;

            // 4. Update nomor invoice yang terdampak bug secara berurutan
            \Illuminate\Support\Facades\DB::transaction(function () use ($buggedInvoices, $startFrom) {
                foreach ($buggedInvoices as $idx => $inv) {
                    $parts = explode('/', $inv->invoice_number);
                    if (count($parts) >= 4) {
                        $parts[3] = str_pad($startFrom + $idx, 3, '0', STR_PAD_LEFT);
                        $inv->invoice_number = implode('/', $parts);
                        $inv->save();
                    }
                }
            });

            \Illuminate\Support\Facades\Log::info("[Invoice Backend Auto-Repair] Berhasil memperbaiki {$buggedInvoices->count()} invoice mulai dari urutan {$startFrom}.");

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("[Invoice Backend Auto-Repair] Error: " . $e->getMessage());
        }
    }

    /**
     * Method alternatif yang lebih sederhana - langsung pakai ID transaksi sebagai urutan
     * Karena 1 transaksi hanya akan punya 1 invoice, sebenarnya urutan selalu 001
     */
    public static function generateNumberSimple($transaction)
    {
        $orderId = $transaction->order_id;
        $roomCode = self::getRoomTypeCode($transaction->room_type);
        $date = date('Ymd');
        
        // Cek apakah sudah ada invoice untuk transaksi ini
        $existingInvoice = self::whereHas('transaction', function($q) use ($orderId) {
            $q->where('order_id', $orderId);
        })->first();
        
        if ($existingInvoice) {
            throw new \Exception('Transaksi ini sudah memiliki invoice');
        }
        
        // Karena 1 transaksi hanya 1 invoice, urutan selalu 001
        return $orderId . '/' . $roomCode . '/' . $date . '/001';
    }

    // =========================================================
    // METHODS
    // =========================================================

    /**
     * Cek apakah invoice bisa di-download
     */
    public function isDownloadable(): bool
    {
        return in_array($this->status, ['settlement', 'pending']);
    }

    /**
     * Cek apakah invoice sudah dibayar
     */
    public function isPaid(): bool
    {
        return $this->status === 'settlement';
    }

    /**
     * Cek apakah invoice masih pending
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Cek apakah invoice expired
     */
    public function isExpired(): bool
    {
        return $this->status === 'expired';
    }

    /**
     * Mendapatkan order_id dari nomor invoice
     */
    public function getOrderIdFromNumberAttribute()
    {
        $parts = explode('/', $this->invoice_number);
        return $parts[0]; // Ambil bagian pertama (order_id)
    }

    /**
     * Mendapatkan room code dari nomor invoice
     */
    public function getRoomCodeFromNumberAttribute()
    {
        $parts = explode('/', $this->invoice_number);
        return $parts[1] ?? null;
    }

    // =========================================================
    // ACCESSORS
    // =========================================================

     /**
     * Dapatkan nomor urut dari invoice (accessor)
     */
    public function getSequenceNumberAttribute()
    {
        $parts = explode('/', $this->invoice_number);
        return (int) ($parts[3] ?? 0);
    }
    
    /**
     * Dapatkan tahun dari invoice
     */
    public function getYearFromNumberAttribute()
    {
        $parts = explode('/', $this->invoice_number);
        return (int) ($parts[4] ?? date('Y'));
    }

    /**
     * Format total invoice dari transaksi
     */
    public function getFormattedTotalAttribute()
    {
        if (!$this->transaction) {
            return 'Rp 0';
        }
        return 'Rp ' . number_format($this->transaction->gross_amount, 0, ',', '.');
    }

    /**
     * Format tanggal invoice
     */
    public function getFormattedDateAttribute()
    {
        return $this->created_at->format('d F Y');
    }

    /**
     * Mendapatkan status dengan badge HTML
     */
    public function getStatusBadgeAttribute()
    {
        $badges = [
            'pending' => '<span class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800">Pending</span>',
            'settlement' => '<span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">Settlement</span>',
            'expired' => '<span class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800">Expired</span>',
            'expire' => '<span class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800">Expired</span>', // untuk yg pakai 'expire'
        ];

        return $badges[$this->status] ?? '<span class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800">' . ucfirst($this->status) . '</span>';
    }

    /**
     * Metadata pengingat batas kedaluwarsa untuk invoice berstatus pending.
     */
    public function expiryReminderMeta(?Carbon $now = null): ?array
    {
        if ($this->status !== 'pending' || !$this->transaction || $this->transaction->status !== 'pending') {
            return null;
        }

        $effectiveExpiredAt = $this->transaction->effectiveExpiredAt();
        if (!$effectiveExpiredAt) {
            return null;
        }

        $now        = $now ?: Carbon::now();
        $diffMins   = $now->diffInMinutes($effectiveExpiredAt, false);
        $isOverdue  = $diffMins <= 0;
        $isUrgent   = $diffMins <= 1440; // <= 24 jam

        if ($isOverdue) {
            $remainingText = 'Melewati batas waktu';
            $badgeText     = 'Lewat batas';
        } elseif ($diffMins < 60) {
            $remainingText = 'Sisa ' . max(1, $diffMins) . ' menit';
            $badgeText     = $remainingText;
        } else {
            $totalHours = (int) floor($diffMins / 60);
            $days       = intdiv($totalHours, 24);
            $hours      = $totalHours % 24;

            if ($days >= 1) {
                $remainingText = $hours > 0 ? "Sisa {$days} hari {$hours} jam" : "Sisa {$days} hari";
                $badgeText     = 's.d. ' . $effectiveExpiredAt->format('d/m H:i') . " ({$days} hr)";
            } else {
                $remainingText = "Sisa {$hours} jam";
                $badgeText     = "Sisa {$hours} jam (" . $effectiveExpiredAt->format('d/m H:i') . ')';
            }
        }

        return [
            'expired_at_iso' => $effectiveExpiredAt->toIso8601String(),
            'formatted_at'   => $effectiveExpiredAt->format('d/m/Y H:i'),
            'pdf_date'       => $effectiveExpiredAt->translatedFormat('d F Y H:i'),
            'short_date'     => $effectiveExpiredAt->format('d/m H:i'),
            'remaining_text' => $remainingText,
            'badge_text'     => $badgeText,
            'is_manual'      => $this->isManual() || $this->transaction->isManualPayment(),
            'is_urgent'      => $isUrgent,
            'is_overdue'     => $isOverdue,
        ];
    }

    /**
     * Nama creator untuk display
     */
    public function getCreatorNameAttribute()
    {
        return $this->creator ? $this->creator->name : 'System';
    }

    // =========================================================
    // SCOPES
    // =========================================================

    public function scopeOfStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeSettlement($query)
    {
        return $query->where('status', 'settlement');
    }

    public function scopeExpired($query)
    {
        return $query->whereIn('status', ['expired', 'expire']);
    }

    public function scopeDateRange($query, $startDate, $endDate)
    {
        if ($startDate && $endDate) {
            $start = \Carbon\Carbon::parse($startDate)->startOfDay();
            $end = \Carbon\Carbon::parse($endDate)->endOfDay();
            return $query->whereBetween('created_at', [$start, $end]);
        }
        return $query;
    }

    public function scopeSearch($query, $search)
    {
        if ($search) {
            return $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('transaction', function($tq) use ($search) {
                      $tq->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('order_id', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('npwp', 'like', "%{$search}%")
                        ->orWhere('business_field', 'like', "%{$search}%")
                        ->orWhere('room_type', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('room', function($rq) use ($search) {
                            $rq->where('room_number', 'like', "%{$search}%");
                        })
                        ->orWhereHas('location', function($lq) use ($search) {
                            $lq->where('name', 'like', "%{$search}%");
                        });
                  });
            });
        }
        return $query;
    }

    /**
     * Scope filter sumber transaksi: 'manual', 'online', atau 'bonus'
     */
    public function scopeSource($query, $source)
    {
        if ($source === 'manual') {
            return $query->where(function($q) {
                $q->where('invoice_number', 'like', 'MANUAL%')
                  ->orWhereHas('transaction', fn($tq) => $tq->where('payment_type', 'manual'));
            });
        } elseif ($source === 'bonus') {
            return $query->where(function($q) {
                $q->where('invoice_number', 'like', 'BONUS%')
                  ->orWhereHas('transaction', fn($tq) => $tq->where('payment_type', 'bonus'));
            });
        } elseif ($source === 'online') {
            return $query->where(function($q) {
                $q->where('invoice_number', 'not like', 'MANUAL%')
                  ->where('invoice_number', 'not like', 'BONUS%')
                  ->whereHas('transaction', fn($tq) => $tq->whereNotIn('payment_type', ['manual', 'bonus']));
            });
        }
        return $query;
    }

    /**
     * Scope filter tipe layanan / ruangan
     */
    public function scopeRoomType($query, $roomType)
    {
        if ($roomType) {
            return $query->whereHas('transaction', function($tq) use ($roomType) {
                $tq->where('room_type', $roomType);
            });
        }
        return $query;
    }

    /**
     * Scope untuk mencari berdasarkan order_id
     */
    public function scopeByOrderId($query, $orderId)
    {
        return $query->where('invoice_number', 'like', $orderId . '/%');
    }
}
