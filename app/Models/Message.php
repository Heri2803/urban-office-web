<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use HasFactory, SoftDeletes;

    // ========== CONSTANTS ==========

    const ATTACHMENT_TYPE_IMAGE = 'image';
    const ATTACHMENT_TYPE_PDF   = 'pdf';
    const ATTACHMENT_TYPE_WORD  = 'word';
    const ATTACHMENT_TYPE_EXCEL = 'excel';

    const MAX_FILE_SIZE_BYTES = 5 * 1024 * 1024; // 5MB

    const ALLOWED_MIME_TYPES = [
        // Image
        'image/jpeg',
        'image/png',
        'image/jpg',
        'image/gif',
        'image/webp',
        // PDF
        'application/pdf',
        // Word
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        // Excel
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    const ALLOWED_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp',   // Image
        'pdf',                                   // PDF
        'doc', 'docx',                           // Word
        'xls', 'xlsx',                           // Excel
    ];

    // ========== FILLABLE ==========

    protected $fillable = [
        'sender_id',
        'receiver_id',
        'message',
        'attachment',
        'attachment_name',
        'attachment_size',
        'attachment_mime',
        'attachment_type',  // ← BARU: enum(image|pdf|word|excel)
        'is_read',
        'read_at',
        'is_edited',        // ← BARU: boolean flag
        'edited_at',        // ← BARU: timestamp edit terakhir
    ];

    // ========== CASTS ==========

    protected $casts = [
        'is_read'    => 'boolean',
        'is_edited'  => 'boolean',  // ← BARU
        'read_at'    => 'datetime',
        'edited_at'  => 'datetime', // ← BARU
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime', // ← BARU: soft delete
    ];

    // ========== RELATIONSHIPS ==========

    /**
     * User yang mengirim pesan
     */
    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * User yang menerima pesan
     */
    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    // ========== SCOPES ==========

    /**
     * Scope untuk pesan antara dua user
     */
    public function scopeBetweenUsers($query, $user1Id, $user2Id)
    {
        return $query->where(function ($q) use ($user1Id, $user2Id) {
            $q->where('sender_id', $user1Id)
              ->where('receiver_id', $user2Id);
        })->orWhere(function ($q) use ($user1Id, $user2Id) {
            $q->where('sender_id', $user2Id)
              ->where('receiver_id', $user1Id);
        });
    }

    /**
     * Scope untuk pesan yang belum dibaca
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope untuk pesan yang dikirim oleh user tertentu
     */
    public function scopeSentBy($query, $userId)
    {
        return $query->where('sender_id', $userId);
    }

    /**
     * Scope untuk pesan yang diterima oleh user tertentu
     */
    public function scopeReceivedBy($query, $userId)
    {
        return $query->where('receiver_id', $userId);
    }

    /**
     * Scope untuk pesan dalam location tertentu
     */
    public function scopeInLocation($query, $locationId)
    {
        return $query->whereHas('sender', function ($q) use ($locationId) {
            $q->where('location_id', $locationId);
        })->orWhereHas('receiver', function ($q) use ($locationId) {
            $q->where('location_id', $locationId);
        });
    }

    /**
     * Scope untuk pesan yang sudah diedit
     */
    public function scopeEdited($query)
    {
        return $query->where('is_edited', true);
    }

    // ========== METHODS: READ ==========

    /**
     * Tandai pesan sebagai sudah dibaca
     */
    public function markAsRead()
    {
        if (!$this->is_read) {
            $this->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }
    }

    // ========== METHODS: ATTACHMENT ==========

    /**
     * Cek apakah pesan memiliki attachment
     */
    public function hasAttachment(): bool
    {
        return !is_null($this->attachment);
    }

    /**
     * Get URL attachment menggunakan Storage facade
     * Lebih reliable daripada manual string concatenation
     */
    public function getAttachmentUrl(): ?string
    {
        if (!$this->hasAttachment()) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($this->attachment);
    }

    /**
     * Get formatted file size
     * Contoh output: "2.5 MB", "512 KB"
     */
    public function getFormattedFileSize(): ?string
    {
        if (!$this->attachment_size) return null;

        $size      = (int) $this->attachment_size;
        $units     = ['B', 'KB', 'MB', 'GB'];
        $unitIndex = 0;

        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }

        return round($size, 2) . ' ' . $units[$unitIndex];
    }

    /**
     * Cek apakah attachment adalah gambar
     * Menggunakan attachment_type yang lebih reliable dari MIME parsing
     */
    public function isImageAttachment(): bool
    {
        // Prioritas: gunakan attachment_type jika ada
        if ($this->attachment_type) {
            return $this->attachment_type === self::ATTACHMENT_TYPE_IMAGE;
        }

        // Fallback: cek dari MIME type (untuk data lama)
        if ($this->attachment_mime) {
            return str_starts_with($this->attachment_mime, 'image/');
        }

        return false;
    }

    /**
     * Cek apakah attachment adalah PDF
     */
    public function isPdfAttachment(): bool
    {
        if ($this->attachment_type) {
            return $this->attachment_type === self::ATTACHMENT_TYPE_PDF;
        }

        return $this->attachment_mime === 'application/pdf';
    }

    /**
     * Cek apakah attachment adalah Word document
     */
    public function isWordAttachment(): bool
    {
        if ($this->attachment_type) {
            return $this->attachment_type === self::ATTACHMENT_TYPE_WORD;
        }

        return in_array($this->attachment_mime, [
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    /**
     * Cek apakah attachment adalah Excel spreadsheet
     */
    public function isExcelAttachment(): bool
    {
        if ($this->attachment_type) {
            return $this->attachment_type === self::ATTACHMENT_TYPE_EXCEL;
        }

        return in_array($this->attachment_mime, [
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Resolve attachment_type dari MIME type
     * Digunakan saat menyimpan attachment baru di Controller
     */
    public static function resolveAttachmentType(string $mimeType): ?string
    {
        if (str_starts_with($mimeType, 'image/')) {
            return self::ATTACHMENT_TYPE_IMAGE;
        }

        if ($mimeType === 'application/pdf') {
            return self::ATTACHMENT_TYPE_PDF;
        }

        if (in_array($mimeType, [
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])) {
            return self::ATTACHMENT_TYPE_WORD;
        }

        if (in_array($mimeType, [
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])) {
            return self::ATTACHMENT_TYPE_EXCEL;
        }

        return null;
    }

    /**
     * Get icon class (FontAwesome) berdasarkan attachment_type
     * Berguna untuk response JSON ke frontend
     */
    public function getAttachmentIcon(): string
    {
        switch ($this->attachment_type) {
            case self::ATTACHMENT_TYPE_IMAGE:
                return 'fas fa-image';
            case self::ATTACHMENT_TYPE_PDF:
                return 'fas fa-file-pdf';
            case self::ATTACHMENT_TYPE_WORD:
                return 'fas fa-file-word';
            case self::ATTACHMENT_TYPE_EXCEL:
                return 'fas fa-file-excel';
            default:
                return 'fas fa-file';
        }
    }

    /**
     * Get warna badge berdasarkan attachment_type
     * Berguna untuk response JSON ke frontend
     */
    public function getAttachmentColor(): string
    {
        return match($this->attachment_type) {
            self::ATTACHMENT_TYPE_IMAGE => 'green',
            self::ATTACHMENT_TYPE_PDF   => 'red',
            self::ATTACHMENT_TYPE_WORD  => 'blue',
            self::ATTACHMENT_TYPE_EXCEL => 'emerald',
            default                     => 'gray',
        };
    }

    // ========== METHODS: EDIT ==========

    /**
     * Format waktu pesan untuk display
     */
    public function getTimeAgo(): string
    {
        return $this->created_at->diffForHumans();
    }

    /**
     * Cek apakah pesan bisa diakses oleh user
     */
    public function canAccess(int $userId): bool
    {
        return $this->sender_id == $userId || $this->receiver_id == $userId;
    }

    /**
     * Cek apakah pesan bisa diedit
     * Hanya sender, dalam 15 menit setelah dikirim
     */
    public function canBeEditedBy(int $userId): bool
    {
        return $this->sender_id == $userId &&
               $this->created_at->addMinutes(15)->isFuture();
    }

    /**
     * Cek apakah pesan bisa dihapus
     * Sender selalu bisa hapus, admin bisa hapus di location-nya
     */
    public function canBeDeletedBy(int $userId): bool
    {
        // Sender selalu bisa hapus pesannya sendiri
        if ($this->sender_id == $userId) {
            return true;
        }

        $user = User::find($userId);

        if (!$user) return false;

        // Admin bisa hapus pesan di location-nya
        if ($user->role === 'admin') {
            $sender = User::find($this->sender_id);
            return $sender && $sender->location_id == $user->location_id;
        }

        return false;
    }

    /**
     * Tandai pesan sebagai sudah diedit
     * Menggantikan cara lama yang append string "(edited)"
     */
    public function markAsEdited(string $newMessage): void
    {
        $this->update([
            'message'   => $newMessage,
            'is_edited' => true,
            'edited_at' => now(),
        ]);
    }
}