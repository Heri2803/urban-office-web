<?php

namespace App\Models;

use App\Constants\NotarisConstants;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class NotarisServiceDocument extends Model
{
    use HasFactory;

    protected $table = 'notaris_service_documents';

    protected $fillable = [
        'notaris_service_request_id',
        'type',
        'status',
        'document_name',
        'file_path',
        'original_filename',
        'file_size',
        'mime_type',
        'notes',
        'uploaded_by',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'file_size'   => 'integer',
        'verified_at' => 'datetime',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
    ];

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isPending(): bool
    {
        return empty($this->status) || $this->status === 'pending';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'Lolos / Terverifikasi',
            'rejected' => 'Ditolak / Perlu Perbaikan',
            default    => 'Menunggu Verifikasi',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
            default    => 'bg-amber-50 text-amber-700 border-amber-200',
        };
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(NotarisServiceRequest::class, 'notaris_service_request_id');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(NotarisServiceRequest::class, 'notaris_service_request_id');
    }

    public function getTitleAttribute(): string
    {
        return $this->document_name ?: $this->original_filename ?: 'Dokumen Prasyarat';
    }

    public function getFileNameAttribute(): string
    {
        return $this->original_filename ?: basename($this->file_path);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/') || 
               in_array(strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif']);
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf' || 
               strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION)) === 'pdf';
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getDocumentTypeAttribute(): ?string
    {
        return $this->attributes['type'] ?? null;
    }

    public function isInput(): bool
    {
        return $this->type === NotarisConstants::DOC_TYPE_INPUT;
    }

    public function isOutput(): bool
    {
        return $this->type === NotarisConstants::DOC_TYPE_OUTPUT;
    }

    /**
     * URL download publik / storage
     */
    public function getFileUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }

    /**
     * Ukuran file yang terbaca manusia (e.g. 2.5 MB)
     */
    public function getFormattedFileSizeAttribute(): string
    {
        if (!$this->file_size) {
            return '-';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $power = $this->file_size > 0 ? floor(log($this->file_size, 1024)) : 0;

        return number_format($this->file_size / (1024 ** $power), 1, ',', '.') . ' ' . $units[$power];
    }

    public function getFormattedSizeAttribute(): string
    {
        return $this->formatted_file_size;
    }
}
