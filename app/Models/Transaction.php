<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasLocationScope;
use Carbon\Carbon;

class Transaction extends Model
{
    use HasFactory, HasLocationScope, \App\Traits\RoomAvailabilityTrait;

    protected $fillable = [
        'user_id',
        'city_id',
        'location_id',
        'room_id',
        'city',
        'room_type',
        'jumlah_orang',
        'booking_date',
        'start_time',
        'paket',
        'bulan',
        'tahun',
        'minggu',
        'jam',
        'hari',
        'service_category_id',
        'status_pkp',
        'phone',
        'nama_lengkap',
        'representative_position',
        'email',
        'order_id',
        'gross_amount',
        'deposit',
        'bundling_notaris_service_id',
        'bundling_amount',
        'bundling_use_notaris_partner',
        'deposit_status',
        'deposit_notes',
        'deposit_refunded_at',
        'lunch_total',
        'coffee_break',
        'company_name',
        'entity_type',
        'company_address',
        'business_field',
        'notes',
        'nik',
        'identity_type',
        'npwp',
        'payment_type',
        'status',
        'cafe_kitchen_status',
        'snap_token',
        'redirect_url',
        'transaction_time',
        'expired_at',
        'is_read',
        // TAMBAHKAN FIELD INI:
        'created_by', // untuk tracking admin yang input manual
        'contract_date', // untuk kebutuhan pembuatan kontrak legal PDF
        'custom_end_date', // tanggal berakhir custom untuk kontrak manual VO/PO
        'promo_code',
        'discount_amount',
        'bonus_discount',
        'parent_id',
        'modification_type',
        'additional_notes',
    ];

    protected $casts = [
        'user_id'          => 'integer',
        'parent_id'        => 'integer',
        'city_id'          => 'integer',
        'location_id'      => 'integer',
        'room_id'          => 'integer',
        'jumlah_orang'     => 'integer',
        'booking_date'     => 'date',
        'custom_end_date'  => 'date',
        'bulan'            => 'integer',
        'tahun'            => 'integer',
        'minggu'           => 'integer',
        'jam'              => 'integer',
        'hari'             => 'integer',
        'gross_amount'     => 'decimal:2',
        'deposit'          => 'decimal:2',
        'bundling_notaris_service_id' => 'integer',
        'bundling_amount'  => 'decimal:2',
        'bundling_use_notaris_partner' => 'boolean',
        'deposit_refunded_at' => 'datetime',
        'lunch_total'      => 'decimal:2',
        'is_read'          => 'boolean',
        'transaction_time' => 'datetime',
        'expired_at'       => 'datetime',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
        // TAMBAHKAN CAST UNTUK FIELD BARU:
        'created_by'       => 'integer',
        'contract_date'    => 'date',
        'discount_amount'  => 'decimal:2',
    ];

    protected $appends = [
        'booking_id',
        'booking_time_formatted',
        'duration_text',
        'participants_text',
        'service_type_slug',
    ];

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function parent()
    {
        return $this->belongsTo(Transaction::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Transaction::class, 'parent_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function bundlingNotarisService()
    {
        return $this->belongsTo(NotarisService::class, 'bundling_notaris_service_id');
    }

    /**
     * Deteksi bentrok booking sebuah ruang pada rentang waktu tertentu.
     *
     * Overlap dua arah: booking lama bentrok bila
     *   existingStart < newEnd  DAN  existingEnd > newStart.
     * Memakai withoutGlobalScope(LocationScope) agar konsisten untuk siapa pun
     * yang memanggil (bentrok ditentukan oleh ruang, bukan lokasi si pemanggil).
     *
     * @param  int|string  $roomId
     * @param  string      $bookingDate    'Y-m-d'
     * @param  string      $startTime      'H:i' / 'H:i:s'
     * @param  int         $durationHours  durasi jam
     * @param  int|null    $ignoreId       transaksi yang diabaikan (mis. saat edit)
     */
    public static function hasBookingConflict($roomId, $bookingDate, $startTime, $durationHours, $ignoreId = null): bool
    {
        $newEnd = Carbon::parse($bookingDate . ' ' . $startTime)
            ->addHours((int) $durationHours)
            ->format('H:i:s');

        return static::withoutGlobalScope(\App\Models\Scopes\LocationScope::class)
            ->where('room_id', $roomId)
            ->where('booking_date', $bookingDate)
            ->whereNotIn('status', ['canceled', 'cancelled', 'failed', 'expire', 'deny'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $newEnd)                                        // existingStart < newEnd
            ->whereRaw('ADDTIME(start_time, SEC_TO_TIME(jam * 3600)) > ?', [$startTime]) // existingEnd > newStart
            ->exists();
    }

    public function serviceCategory()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id')
            ->withDefault([
                'name'        => 'Tanpa Kategori',
                'description' => null,
            ]);
    }

    public function lunches()
    {
        return $this->hasMany(TransactionLunch::class);
    }

    // Klaim bonus meeting yang tertaut ke transaksi ini (untuk rincian invoice).
    public function bonusClaim()
    {
        return $this->hasOne(BonusClaim::class, 'meeting_transaction_id');
    }

    public function documents()
    {
        return $this->hasMany(Document::class, 'transaction_id');
    }

    public function contract()
    {
        return $this->hasOne(Contract::class, 'transaction_id');
    }

    /**
     * Draft/addendum perpanjangan yang dibuat oleh transaksi ini.
     */
    public function renewalAddendum()
    {
        return $this->hasOne(Addendum::class, 'transaction_id');
    }

    public function notarisServiceRequest()
    {
        return $this->hasOne(NotarisServiceRequest::class, 'transaction_id');
    }

    public function parentTransaction()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function addonTransactions()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Nominal biaya sewa murni (gross_amount dikurangi deposit dan biaya bundling legalitas).
     */
    public function pureRentAmount(): int
    {
        $gross    = (int) round((float) ($this->gross_amount ?? 0));
        $deposit  = (int) round((float) ($this->deposit ?? 0));
        $bundling = (int) round((float) ($this->bundling_amount ?? 0));

        return max(0, $gross - $deposit - $bundling);
    }

    public function verifiedDocuments()
    {
        return $this->hasMany(Document::class, 'transaction_id')->where('status', 'verified');
    }

    public function pendingDocuments()
    {
        return $this->hasMany(Document::class, 'transaction_id')->where('status', 'pending');
    }

    // =========================================================
    // RELATIONSHIPS BARU UNTUK INVOICE
    // =========================================================

    /**
     * Relasi ke invoice (satu transaksi punya satu invoice)
     */
    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'transaction_id');
    }

    /**
     * Relasi ke kontrak (Satu transaksi bisa memiliki riwayat/arsip kontrak)
     */
    public function contracts()
    {
        return $this->hasMany(Contract::class, 'transaction_id');
    }

    /**
     * Relasi ke user yang membuat transaksi manual (admin)
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function affiliateCommission()
    {
        return $this->hasOne(AffiliateCommission::class, 'transaction_id');
    }

    // =========================================================
    // BOOT METHOD
    // =========================================================

    protected static function boot()
    {
        parent::boot();

        static::saved(function ($model) {
            $lunchTotal = $model->calculateLunchTotal();
            if ($model->lunch_total != $lunchTotal) {
                $model->updateQuietly(['lunch_total' => $lunchTotal]);
            }
        });

        static::deleting(function ($model) {
            $model->lunches()->delete();
            // Opsional: hapus juga invoice terkait
            $model->invoice()->delete();
        });

        // TAMBAHKAN: auto-set created_by jika dari admin dan belum diisi
        static::creating(function ($model) {
            if (auth()->check() && auth()->user()->isAdmin() && !$model->created_by) {
                $model->created_by = auth()->id();
            }
        });
    }

    // =========================================================
    // METHODS
    // =========================================================

    /**
     * Hitung total lunch dari relasi
     */
    public function calculateLunchTotal()
    {
        return $this->lunches()->sum('subtotal');
    }

    /**
     * Get total amount termasuk lunch
     */
    public function getTotalAmountAttribute()
    {
        return $this->gross_amount + $this->lunch_total;
    }

    /**
     * Cek apakah transaksi ini sudah memiliki invoice
     */
    public function hasInvoice(): bool
    {
        return $this->invoice()->exists();
    }

    /**
     * Periode sewa yang harus dicetak pada invoice.
     *
     * Untuk transaksi renewal, addendum adalah sumber kebenaran periode karena
     * transaksi lama direplikasi saat checkout. Transaksi reguler tetap memakai
     * booking_date dan kolom durasinya sendiri.
     */
    public function invoiceRentalPeriod(): array
    {
        if ($this->room_type === 'Private Office' && app(\App\Services\PrivateOffice\LeaseService::class)->handles($this)) {
            $item = app(\App\Services\PrivateOffice\LeaseService::class)->paymentItem($this->id);
            $document = $item->addendum_id ? Addendum::findOrFail($item->addendum_id) : Contract::findOrFail($item->contract_id);
            $snapshot = is_array($document->po_snapshot) ? $document->po_snapshot : [];
            $period = \App\Services\PrivateOffice\LeasePeriodService::snapshotPeriod(
                $snapshot,
                $document->start_date?->toDateString(),
                $document->end_date?->toDateString()
            );

            return [
                'start_formatted' => Carbon::parse($snapshot['start_date'])->format('d F Y'),
                'duration' => $period['months'] > 0 ? $period['months'] : $period['days'],
                'duration_unit' => $period['months'] > 0 ? 'Bulan' : 'Hari',
                'duration_text' => ucwords($period['duration_text']).' — Termin '.$item->position,
                'end_formatted' => Carbon::parse($snapshot['end_date'])->format('d F Y'),
                'show_end_date' => true,
            ];
        }
        $addendum = $this->relationLoaded('renewalAddendum')
            ? $this->getRelation('renewalAddendum')
            : $this->renewalAddendum()->first();

        if ($addendum) {
            $unit = $addendum->duration_type === 'year' ? 'Tahun' : 'Bulan';

            return [
                'start_formatted' => Carbon::parse($addendum->start_date)->format('d F Y'),
                'duration'        => (int) $addendum->duration,
                'duration_unit'   => $unit,
                'duration_text'   => (int) $addendum->duration . ' ' . $unit,
                'end_formatted'   => Carbon::parse($addendum->end_date)->format('d F Y'),
                'show_end_date'   => true,
            ];
        }

        $startDate      = $this->booking_date ? Carbon::parse($this->booking_date) : now();
        $startFormatted = $startDate->format('d F Y');
        if ($this->start_time) {
            $startFormatted .= ' ' . Carbon::parse($this->start_time)->format('H:i');
        }

        $duration = 0;
        $unit     = '';
        $carbonUnit = null;

        foreach ([
            'tahun'  => ['Tahun', 'year'],
            'bulan'  => ['Bulan', 'month'],
            'minggu' => ['Minggu', 'week'],
            'hari'   => ['Hari', 'day'],
            'jam'    => ['Jam', 'hour'],
        ] as $field => [$label, $carbonInterval]) {
            if ((int) $this->{$field} > 0) {
                $duration   = (int) $this->{$field};
                $unit       = $label;
                $carbonUnit = $carbonInterval;
                break;
            }
        }

        $endFormatted = $startDate->format('d F Y');
        if ($duration > 0 && $carbonUnit) {
            if ($carbonUnit === 'hour') {
                $startDateTime = Carbon::parse(
                    $startDate->toDateString() . ' ' . ($this->start_time ?: '00:00:00')
                );
                $endFormatted = $startDateTime->addHours($duration)->format('d F Y H:i');
            } else {
                $endFormatted = $startDate->copy()
                    ->add($carbonUnit, $duration)
                    ->subDay()
                    ->format('d F Y');
            }
        }

        return [
            'start_formatted' => $startFormatted,
            'duration'        => $duration,
            'duration_unit'   => $unit,
            'duration_text'   => $duration > 0 ? $duration . ' ' . $unit : 'Tidak ditentukan',
            'end_formatted'   => $endFormatted,
            'show_end_date'   => $duration > 0 && $unit !== 'Jam',
        ];
    }

    /**
     * Cek apakah transaksi ini adalah transaksi manual (diinput admin)
     */
    public function isManual(): bool
    {
        // Cek dari order_id (format MANUAL-ORDER-YYYYMMDD-XXX)
        return str_starts_with($this->order_id, 'MANUAL-ORDER');
    }

    /**
     * Cek apakah transaksi ini dibuat oleh admin
     */
    public function isCreatedByAdmin(): bool
    {
        return !is_null($this->created_by);
    }

    public function isSettlement(): bool
    {
        return $this->status === 'settlement';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isExpire(): bool
    {
        return $this->status === 'expire';
    }

    /**
     * Cek apakah dokumen Virtual Office sudah lengkap
     */
    public function hasCompleteDocuments(): bool
    {
        if ($this->room_type !== 'Virtual Office') {
            return true;
        }

        $requiredTypes = ['ktp', 'npwp', 'akta_perusahaan', 'siup_nib'];
        $uploadedTypes = $this->documents()
            ->where('status', 'verified')
            ->pluck('document_type')
            ->toArray();

        return empty(array_diff($requiredTypes, $uploadedTypes));
    }

    /**
     * Progress upload dokumen Virtual Office
     */
    public function getDocumentProgressAttribute(): array
    {
        if ($this->room_type !== 'Virtual Office') {
            return ['total' => 0, 'uploaded' => 0, 'verified' => 0, 'percentage' => 0];
        }

        $requiredTypes  = ['ktp', 'npwp', 'akta_perusahaan', 'siup_nib'];
        $uploadedDocs   = $this->documents()->get()->groupBy('document_type');
        $uploaded       = $uploadedDocs->count();
        $verified       = $this->documents()->where('status', 'verified')->count();

        return [
            'total'      => count($requiredTypes),
            'uploaded'   => $uploaded,
            'verified'   => $verified,
            'percentage' => $uploaded > 0 ? round(($uploaded / count($requiredTypes)) * 100) : 0,
        ];
    }

    // =========================================================
    // SCOPES
    // =========================================================

    public function scopeSettlement($query)
    {
        return $query->where('status', 'settlement');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeExpire($query)
    {
        return $query->where('status', 'expire');
    }

    /**
     * Batas kedaluwarsa sesi online Midtrans (jam).
     */
    public static function snapExpiryHours(): int
    {
        return max(1, (int) config('midtrans.snap_expiry_hours', 24));
    }

    /**
     * Batas kedaluwarsa invoice manual (jam, default 168 = 7 hari).
     */
    public static function manualExpiryHours(): int
    {
        return max(1, (int) config('midtrans.manual_expiry_hours', 168));
    }

    /**
     * Cek apakah transaksi berasal dari jalur manual.
     */
    public function isManualPayment(): bool
    {
        return $this->payment_type === 'manual'
            || str_starts_with((string) $this->order_id, 'MANUAL');
    }

    /**
     * Hitung timestamp kedaluwarsa efektif transaksi.
     * Prioritaskan kolom expired_at; fallback ke created_at + 168 jam (manual) / 24 jam (online).
     */
    public function effectiveExpiredAt(): ?Carbon
    {
        if ($this->expired_at) {
            return Carbon::parse($this->expired_at);
        }

        if (!$this->created_at) {
            return null;
        }

        $hours = $this->isManualPayment()
            ? self::manualExpiryHours()
            : self::snapExpiryHours();

        return Carbon::parse($this->created_at)->addHours($hours);
    }

    /**
     * Kondisi jendela pending yang masih aktif (belum melewati batas kedaluwarsa).
     */
    public function scopeWherePendingWindowActive($query, ?Carbon $now = null)
    {
        $now          = $now ?: Carbon::now();
        $onlineCutoff = $now->copy()->subHours(self::snapExpiryHours());
        $manualCutoff = $now->copy()->subHours(self::manualExpiryHours());

        return $query->where(function ($q) use ($now, $onlineCutoff, $manualCutoff) {
            $q->where('expired_at', '>', $now)
              ->orWhere(function ($q2) use ($onlineCutoff, $manualCutoff) {
                  $q2->whereNull('expired_at')
                     ->where(function ($q3) use ($onlineCutoff, $manualCutoff) {
                         $q3->where(function ($qm) use ($manualCutoff) {
                             $qm->where(function ($m) {
                                 $m->where('payment_type', 'manual')
                                   ->orWhere('order_id', 'like', 'MANUAL%');
                             })->where('created_at', '>', $manualCutoff);
                         })->orWhere(function ($qo) use ($onlineCutoff) {
                             $qo->where(function ($o) {
                                 $o->whereNull('payment_type')
                                   ->orWhere('payment_type', '!=', 'manual');
                             })->where(function ($o2) {
                                 $o2->whereNull('order_id')
                                    ->orWhere('order_id', 'not like', 'MANUAL%');
                             })->where('created_at', '>', $onlineCutoff);
                         });
                     });
              });
        });
    }

    /**
     * Kondisi jendela pending yang sudah kedaluwarsa (expired_at <= now atau fallback null lewat).
     */
    public function scopeWherePendingWindowExpired($query, ?Carbon $now = null)
    {
        $now          = $now ?: Carbon::now();
        $onlineCutoff = $now->copy()->subHours(self::snapExpiryHours());
        $manualCutoff = $now->copy()->subHours(self::manualExpiryHours());

        return $query->where(function ($q) use ($now, $onlineCutoff, $manualCutoff) {
            $q->where('expired_at', '<=', $now)
              ->orWhere(function ($q2) use ($onlineCutoff, $manualCutoff) {
                  $q2->whereNull('expired_at')
                     ->where(function ($q3) use ($onlineCutoff, $manualCutoff) {
                         $q3->where(function ($qm) use ($manualCutoff) {
                             $qm->where(function ($m) {
                                 $m->where('payment_type', 'manual')
                                   ->orWhere('order_id', 'like', 'MANUAL%');
                             })->where('created_at', '<=', $manualCutoff);
                         })->orWhere(function ($qo) use ($onlineCutoff) {
                             $qo->where(function ($o) {
                                 $o->whereNull('payment_type')
                                   ->orWhere('payment_type', '!=', 'manual');
                             })->where(function ($o2) {
                                 $o2->whereNull('order_id')
                                    ->orWhere('order_id', 'not like', 'MANUAL%');
                             })->where('created_at', '<=', $onlineCutoff);
                         });
                     });
              });
        });
    }

    /**
     * Scope: transaksi PENDING yang masih AKTIF (sesi pembayaran belum kedaluwarsa).
     * Sumber kebenaran = expired_at. Data lama tanpa expired_at (legacy) di-fallback
     * ke +168 jam (manual) atau +24 jam (online) agar tidak dianggap aktif selamanya.
     */
    public function scopePendingActive($query, ?Carbon $now = null)
    {
        return $query->where('status', 'pending')
            ->wherePendingWindowActive($now);
    }

    /**
     * Scope: transaksi yang MEMBLOKIR ketersediaan ruangan.
     * = settlement (lunas) ATAU pending yang masih aktif (lihat scopePendingActive).
     * Dipakai bersama oleh cek konflik saat submit dan penentuan status ruangan,
     * supaya tampilan dropdown dan validasi submit selalu konsisten.
     */
    public function scopeBlockingAvailability($query, ?Carbon $now = null)
    {
        $now = $now ?: Carbon::now();

        return $query->where(function ($q) use ($now) {
            $q->where('status', 'settlement')
              ->orWhere(function ($q2) use ($now) {
                  $q2->where('status', 'pending')
                     ->when(config('private_office.enabled'), fn ($pending) => $pending->where('room_type', '!=', 'Private Office'))
                     ->wherePendingWindowActive($now);
              });
        });
    }

    public function scopeByServiceType($query, $serviceType)
    {
        return $serviceType ? $query->where('room_type', $serviceType) : $query;
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return ($startDate && $endDate)
            ? $query->whereBetween('booking_date', [$startDate, $endDate])
            : $query;
    }

    public function scopeSearch($query, $searchTerm)
    {
        if ($searchTerm) {
            return $query->where(function ($q) use ($searchTerm) {
                $q->where('order_id', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('nama_lengkap', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('phone', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('email', 'LIKE', "%{$searchTerm}%");
            });
        }
        return $query;
    }

    /**
     * Scope untuk transaksi manual (diinput admin)
     */
    public function scopeManual($query)
    {
        return $query->where('order_id', 'like', 'MANUAL-ORDER%');
    }

    /**
     * Scope untuk transaksi dari customer (bukan manual)
     */
    public function scopeFromCustomer($query)
    {
        return $query->where('order_id', 'not like', 'MANUAL-ORDER%');
    }

    // =========================================================
    // ACCESSORS
    // =========================================================

    /**
     * Format waktu booking
     */
    public function getBookingTimeFormattedAttribute()
    {
        if (!empty($this->start_time)) {
            try {
                return date('H:i', strtotime($this->start_time));
            } catch (\Exception $e) {
                return '-';
            }
        }

        if (!empty($this->booking_time)) {
            try {
                return date('H:i', strtotime($this->booking_time));
            } catch (\Exception $e) {
                return '-';
            }
        }

        return '-';
    }

    /**
     * Teks durasi
     */
    public function getDurationTextAttribute()
    {
        if ($this->room_type === 'Private Office') {
            $poSnapshot = $this->relationLoaded('contract') ? $this->contract?->po_snapshot : null;
            if (is_array($poSnapshot) && ! empty($poSnapshot['duration_text'])) {
                return ucwords((string) $poSnapshot['duration_text']);
            }
            if (! empty($this->bulan) && $this->bulan > 0 && ! empty($this->hari) && $this->hari > 0) {
                return $this->bulan . ' Bulan ' . $this->hari . ' Hari';
            }
        }
        if (!empty($this->jam) && $this->jam > 0)    return $this->jam . ' Jam';
        if (!empty($this->hari) && $this->hari > 0)  return $this->hari . ' Hari';
        if (!empty($this->minggu) && $this->minggu > 0) return $this->minggu . ' Minggu';
        if (!empty($this->bulan) && $this->bulan > 0)   return $this->bulan . ' Bulan';
        if (!empty($this->tahun) && $this->tahun > 0)   return $this->tahun . ' Tahun';
        return '-';
    }

    /**
     * Teks jumlah peserta
     */
    public function getParticipantsTextAttribute()
    {
        return (!empty($this->jumlah_orang) && $this->jumlah_orang > 0)
            ? $this->jumlah_orang . ' orang'
            : '-';
    }

    public function getBookingDateOnlyAttribute()
    {
        return $this->booking_date ? $this->booking_date->format('Y-m-d') : null;
    }

    public function getBookingDateTimeAttribute()
    {
        return $this->booking_date ? $this->booking_date->format('Y-m-d H:i:s') : null;
    }

    public function getBookingStartTimeAttribute(): ?Carbon
    {
        if (!$this->booking_date) {
            return null;
        }
        $dateStr = $this->booking_date->format('Y-m-d');
        $timeStr = $this->start_time ? date('H:i:s', strtotime($this->start_time)) : '09:00:00';
        return Carbon::parse("{$dateStr} {$timeStr}", 'Asia/Jakarta');
    }

    public function getBookingEndTimeAttribute(): ?Carbon
    {
        $start = $this->booking_start_time;
        if (!$start) {
            return null;
        }

        $durations = [
            'jam'    => $this->jam ?? 1,
            'hari'   => $this->hari ?? 1,
            'minggu' => $this->minggu ?? 1,
            'bulan'  => $this->bulan ?? 1,
            'tahun'  => $this->tahun ?? 1,
        ];

        return $this->calcBookingEnd(strtolower($this->paket ?? 'hourly'), $durations, $start);
    }

    public function getIsPastAttribute(): bool
    {
        $end = $this->booking_end_time;
        return $end ? $end->isPast() : false;
    }

    public function getIsOngoingAttribute(): bool
    {
        $start = $this->booking_start_time;
        $end   = $this->booking_end_time;
        return ($start && $end) ? now('Asia/Jakarta')->between($start, $end) : false;
    }

    /**
     * Nama creator (admin) untuk display
     */
    public function getCreatorNameAttribute()
    {
        return $this->creator ? $this->creator->name : 'System/Customer';
    }

    /**
     * Cek apakah transaksi sudah memiliki kontrak (contract_date sudah diisi)
     */
    public function getHasContractAttribute(): bool
    {
        return !is_null($this->contract_date);
    }

    /**
     * Format tanggal kontrak untuk display
     */
    public function getFormattedContractDateAttribute(): string
    {
        return $this->contract_date
            ? $this->contract_date->format('d M Y')
            : 'Belum Diatur';
    }

    /**
     * Slug tipe layanan
     */
    public function getServiceTypeSlugAttribute()
    {
        $mapping = [
            'Meeting Room'    => 'meeting-room',
            'Private Office'  => 'private-office',
            'Sharing Room'    => 'sharing-room',
            'Coworking Space' => 'coworking-space',
            'Virtual Office'  => 'virtual-office',
            'Event Space'     => 'event-space',
        ];

        return $mapping[$this->room_type] ?? strtolower(str_replace(' ', '-', $this->room_type));
    }

    /**
     * Standard Booking ID / Code (diambil dari order_id tabel transactions)
     */
    public function getBookingIdAttribute()
    {
        return !empty($this->order_id) ? $this->order_id : ('UB-' . str_pad($this->id, 5, '0', STR_PAD_LEFT));
    }
}
