<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class Contract extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'invoice_id',
        'created_by',
        'contract_number',
        'type',
        'status',
        'contract_date',
        'start_date',
        'end_date',
        'payment_scheme',
        'next_payment_date',
        'last_paid_date',
        'file_path',
        'signature_path',
        'signed_at',
        'signed_by_name',
        'signed_ip',
        'ematerai_path',
        'ematerai_serial_number',
        'ematerai_uploaded_at',
        'ematerai_uploaded_by',
        'public_token',
        'token_expires_at',
        'termination_reason',
        'terminated_at',
        'parent_contract_id',
        'is_renewal',
        'renewal_order',
        'parent_contract_number_ref',
        'ematerai_pdf_path',
        'ematerai_pdf_needs_refresh',
        'linking_notes',
        'duration_notes',
        'updated_by',
    ];

    protected $casts = [
        'po_snapshot' => \App\Casts\EncryptedPrivateOfficeSnapshot::class,
        'is_renewal'           => 'boolean',
        'renewal_order'        => 'integer',
        'contract_date'        => 'date',
        'start_date'           => 'date',
        'end_date'             => 'date',
        'next_payment_date'    => 'date',
        'last_paid_date'       => 'date',
        'terminated_at'        => 'datetime',
        'signed_at'            => 'datetime',
        'ematerai_uploaded_at' => 'datetime',
        'created_at'           => 'datetime',
        'updated_at'           => 'datetime',
        'token_expires_at'     => 'datetime',
        'ematerai_pdf_needs_refresh' => 'boolean',
    ];

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    /**
     * Relasi ke transaksi
     */
    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    /**
     * Relasi ke invoice
     */
    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    /**
     * Relasi ke user yang membuat kontrak (admin)
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function emateraiUploader()
    {
        return $this->belongsTo(User::class, 'ematerai_uploaded_by');
    }

    /**
     * Relasi ke addendums
     */
    public function addendums()
    {
        return $this->hasMany(Addendum::class, 'contract_id');
    }

    public function latestAddendum()
    {
        return $this->hasOne(Addendum::class, 'contract_id')->latestOfMany('addendum_order');
    }

    public function notarisServiceRequest()
    {
        return $this->hasOne(NotarisServiceRequest::class, 'contract_id');
    }

    /**
     * Relasi ke kontrak induk (jika ini adalah kontrak perpanjangan)
     */
    public function parentContract()
    {
        return $this->belongsTo(Contract::class, 'parent_contract_id');
    }

    /**
     * Relasi ke kontrak-kontrak perpanjangan dari kontrak ini
     */
    public function renewals()
    {
        return $this->hasMany(Contract::class, 'parent_contract_id')->orderBy('renewal_order', 'asc');
    }

    // =========================================================
    // SCOPES
    // =========================================================

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'expired');
    }

    public function scopeTerminated($query)
    {
        return $query->where('status', 'terminated');
    }

    public function scopeRenewed($query)
    {
        return $query->where('status', 'renewed');
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeVirtualOffice($query)
    {
        return $query->where('type', 'Virtual Office');
    }

    public function scopePrivateOffice($query)
    {
        return $query->where('type', 'Private Office');
    }

    // =========================================================
    // METHODS
    // =========================================================

    /**
     * Cek apakah kontrak masih draft
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Cek apakah kontrak aktif
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Cek apakah kontrak sudah expired
     */
    public function isExpired(): bool
    {
        return $this->status === 'expired';
    }

    /**
     * Cek apakah kontrak diputus paksa
     */
    public function isTerminated(): bool
    {
        return $this->status === 'terminated';
    }

    /**
     * Cek apakah kontrak diperpanjang
     */
    public function isRenewed(): bool
    {
        return $this->status === 'renewed';
    }

    /**
     * Cek apakah PDF sudah digenerate
     */
    public function hasPdf(): bool
    {
        return !is_null($this->file_path);
    }

    /**
     * Cek apakah kontrak sudah melewati end_date
     * Digunakan oleh scheduler untuk auto-expire
     */
    public function isPastEndDate(): bool
    {
        if (!$this->end_date) return false;
        return $this->end_date->isPast();
    }

    // =========================================================
    // ACCESSORS
    // =========================================================

    /**
     * Status badge HTML untuk ditampilkan di UI
     */
    public function getStatusBadgeAttribute(): string
    {
        $badges = [
            'draft'      => '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700 border border-gray-200">Draft</span>',
            'active'     => '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 border border-green-200">Aktif</span>',
            'expired'    => '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800 border border-orange-200">Expired</span>',
            'terminated' => '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 border border-red-200">Terminated</span>',
            'renewed'    => '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 border border-blue-200">Diperpanjang</span>',
        ];

        return $badges[$this->status] 
            ?? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">' . e(ucfirst($this->status)) . '</span>';
    }

    /**
     * Format contract_date untuk display
     */
    public function getFormattedContractDateAttribute(): string
    {
        return $this->contract_date
            ? $this->contract_date->format('d M Y')
            : 'Belum Diatur';
    }

    /**
     * Format start_date untuk display
     */
    public function getFormattedStartDateAttribute(): string
    {
        return $this->start_date
            ? $this->start_date->format('d M Y')
            : '-';
    }

    /**
     * Format end_date untuk display
     */
    public function getFormattedEndDateAttribute(): string
    {
        return $this->end_date
            ? $this->end_date->format('d M Y')
            : '-';
    }

    /**
     * Sisa hari kontrak
     */
    public function getRemainingDaysAttribute(): ?int
    {
        if (!$this->end_date || !in_array($this->status, ['active', 'renewed'])) return null;
        $remaining = now()->diffInDays($this->end_date, false);
        return $remaining >= 0 ? (int) $remaining : 0;
    }

    /**
     * URL download PDF kontrak
     */
    public function getDownloadUrlAttribute(): ?string
    {
        if (!$this->file_path) return null;
        return asset('storage/' . $this->file_path);
    }

    /**
     * Nama creator untuk display
     */
    public function getCreatorNameAttribute(): string
    {
        return $this->creator ? $this->creator->name : 'System';
    }

    public function hasPublicToken(): bool
    {
        return !is_null($this->public_token);
    }

    /**
     * Apakah kontrak sudah ditandatangani customer (Pihak Kedua).
     * "Belum ditandatangani" = signed_at IS NULL (bukan nilai status).
     */
    public function isSigned(): bool
    {
        if (!is_null($this->signed_at)) {
            return true;
        }

        if ($this->type === 'Private Office' && $this->id) {
            return \Illuminate\Support\Facades\DB::table('po_document_versions')
                ->where('contract_id', $this->id)
                ->whereNotNull('signed_at')
                ->exists();
        }

        return false;
    }

    public function getIsSignedAttribute(): bool
    {
        return $this->isSigned();
    }

    public function scopeSigned($query)
    {
        return $query->whereNotNull('signed_at');
    }

    public function scopeUnsigned($query)
    {
        return $query->whereNull('signed_at');
    }

    public function isTokenValid(): bool
    {
        if (!$this->public_token) return false;
        if (is_null($this->token_expires_at)) return true; // permanent
        return $this->token_expires_at->isFuture();
    }

    public function getPublicVerifyUrlAttribute(): ?string
    {
        if (!$this->public_token) return null;
        return route('contract.public.verify', ['token' => $this->public_token]);
    }

    /**
     * Cek apakah kontrak merupakan perpanjangan
     */
    public function isRenewal(): bool
    {
        return (bool) $this->is_renewal;
    }

    /**
     * Cek apakah kontrak perpanjangan kehilangan tautan kontrak induk (perlu highlight)
     */
    public function isMissingParent(): bool
    {
        return (bool) ($this->is_renewal && is_null($this->parent_contract_id) && empty($this->parent_contract_number_ref));
    }

    public function getIsMissingParentAttribute(): bool
    {
        return $this->isMissingParent();
    }

    /**
     * Apakah kontrak sudah memiliki file PDF utuh bermaterai dari sistem eksternal.
     */
    public function hasEmateraiPdf(): bool
    {
        return !empty($this->ematerai_pdf_path)
            && !$this->ematerai_pdf_needs_refresh
            && Storage::disk('public')->exists($this->ematerai_pdf_path);
    }

    public function isFinalDocumentReady(): bool
    {
        return $this->isSigned() && $this->hasEmaterai();
    }

    public function getIsFinalDocumentReadyAttribute(): bool
    {
        return $this->isFinalDocumentReady();
    }

    public function getEmateraiPdfUrlAttribute(): ?string
    {
        if (!$this->ematerai_pdf_path) return null;
        return asset('storage/' . $this->ematerai_pdf_path);
    }

    /**
     * Apakah kontrak sudah ditempel E-Materai (baik via gambar cap atau PDF eksternal).
     */
    public function hasEmaterai(): bool
    {
        return (!empty($this->ematerai_path) && Storage::disk('public')->exists($this->ematerai_path))
            || $this->hasEmateraiPdf();
    }

    public function getHasEmateraiAttribute(): bool
    {
        return $this->hasEmaterai();
    }

    /**
     * URL publik untuk gambar e-materai
     */
    public function getEmateraiUrlAttribute(): ?string
    {
        if (!$this->ematerai_path) return null;
        return asset('storage/' . $this->ematerai_path);
    }
}
