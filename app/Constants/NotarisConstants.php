<?php

namespace App\Constants;

class NotarisConstants
{
    // ==========================================
    // ROLES
    // ==========================================
    public const ROLE_NOTARIS = 'notaris';

    // ==========================================
    // STATUS PROFIL NOTARIS (notaris_profiles)
    // ==========================================
    public const PROFILE_STATUS_PENDING   = 'pending';
    public const PROFILE_STATUS_APPROVED  = 'approved';
    public const PROFILE_STATUS_SUSPENDED = 'suspended';

    // ==========================================
    // STATUS ORDER / REQUEST (notaris_service_requests)
    // ==========================================
    public const STATUS_PENDING     = 'pending';     // Belum lunas / menunggu verifikasi
    public const STATUS_PAID        = 'paid';        // Lunas Midtrans, siap ditugaskan
    public const STATUS_ASSIGNED    = 'assigned';    // Ditugaskan ke notaris rekanan
    public const STATUS_IN_PROGRESS = 'in_progress'; // Sedang dikerjakan notaris
    public const STATUS_REVIEW      = 'review';      // Berkas diunggah, dicek admin/finance
    public const STATUS_COMPLETED   = 'completed';   // Dokumen sah terbit & selesai
    public const STATUS_CANCELLED   = 'cancelled';   // Dibatalkan

    // ==========================================
    // STATUS PEMBAYARAN (payment_status)
    // ==========================================
    public const PAYMENT_UNPAID   = 'unpaid';
    public const PAYMENT_PAID     = 'paid';
    public const PAYMENT_REFUNDED = 'refunded';

    // ==========================================
    // STATUS PENCAIRAN KOMISI (notaris_payouts)
    // ==========================================
    public const PAYOUT_PENDING  = 'pending';
    public const PAYOUT_APPROVED = 'approved';
    public const PAYOUT_PAID     = 'paid';
    public const PAYOUT_REJECTED = 'rejected';

    // ==========================================
    // SPONSOR SUBSIDI DISKON (discount_sponsor)
    // ==========================================
    public const SPONSOR_NONE    = 'none';
    public const SPONSOR_URBAN   = 'urban';   // Ditanggung Urban Office (fee notaris utuh)
    public const SPONSOR_NOTARIS = 'notaris'; // Ditanggung Notaris (margin Urban utuh)

    // ==========================================
    // TIPE REFERRAL (referral_type)
    // ==========================================
    public const REFERRAL_NONE    = 'none';
    public const REFERRAL_MITRA   = 'mitra';   // Mitra cabang dapat komisi referral
    public const REFERRAL_NOTARIS = 'notaris'; // Notaris bawa tenant VO dapat bonus referral

    // Default persentase komisi referral Notaris (Case 5 - sewa VO tahun pertama)
    public const DEFAULT_NOTARIS_REFERRAL_COMMISSION = 10.00;

    // ==========================================
    // KATEGORI LAYANAN (notaris_services)
    // ==========================================
    public const CATEGORY_BUNDLING  = 'bundling';  // VO + Legalitas
    public const CATEGORY_PERIZINAN = 'perizinan'; // Halal, PIRT, BPOM, NIB, OSS
    public const CATEGORY_AKTA      = 'akta';      // Pendirian/Perubahan PT/CV
    public const CATEGORY_SURAT     = 'surat';     // SKDU, Domisili
    public const CATEGORY_DOKUMEN   = 'dokumen';   // Legalisasi, Waarmerking
    public const CATEGORY_PAJAK     = 'pajak';     // Laporan pajak, SPT

    // ==========================================
    // TIPE DOKUMEN (notaris_service_documents)
    // ==========================================
    public const DOC_TYPE_INPUT  = 'input';  // Berkas persyaratan dari customer
    public const DOC_TYPE_OUTPUT = 'output'; // Berkas resmi jadi dari notaris

    // ==========================================
    // UI BADGE & LABEL CONSTANTS
    // ==========================================
    public const STATUS_BADGES = [
        self::STATUS_PENDING     => 'bg-amber-50 text-amber-700 border-amber-200',
        self::STATUS_PAID        => 'bg-blue-50 text-blue-700 border-blue-200',
        self::STATUS_ASSIGNED    => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        self::STATUS_IN_PROGRESS => 'bg-sky-50 text-sky-700 border-sky-200',
        self::STATUS_REVIEW      => 'bg-purple-50 text-purple-700 border-purple-200',
        self::STATUS_COMPLETED   => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        self::STATUS_CANCELLED   => 'bg-rose-50 text-rose-700 border-rose-200',
        'waiting_approval'       => 'bg-purple-50 text-purple-700 border-purple-200',
        'in_review'              => 'bg-purple-50 text-purple-700 border-purple-200',
        'submitted'              => 'bg-amber-50 text-amber-700 border-amber-200',
    ];

    public const STATUS_LABELS = [
        self::STATUS_PENDING     => 'Menunggu Pembayaran',
        self::STATUS_PAID        => 'Lunas (Siap Ditugaskan)',
        self::STATUS_ASSIGNED    => 'Ditugaskan ke Notaris',
        self::STATUS_IN_PROGRESS => 'Sedang Diproses',
        self::STATUS_REVIEW      => 'Verifikasi Dokumen',
        self::STATUS_COMPLETED   => 'Selesai',
        self::STATUS_CANCELLED   => 'Dibatalkan',
        'waiting_approval'       => 'Menunggu Pengesahan',
        'in_review'              => 'Sedang Ditinjau',
        'submitted'              => 'Menunggu Pembayaran',
    ];

    public static function formatStatusLabel(?string $status): string
    {
        return self::STATUS_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status ?? ''));
    }

    // ==========================================
    // UI BADGE HELPERS (Tailwind CSS)
    // ==========================================
    public static function getStatusBadge(string $status): array
    {
        return match ($status) {
            self::STATUS_PENDING => [
                'label' => 'Menunggu Pembayaran',
                'class' => 'bg-amber-50 text-amber-700 border-amber-200',
                'dot'   => 'bg-amber-400',
            ],
            self::STATUS_PAID => [
                'label' => 'Lunas (Siap Ditugaskan)',
                'class' => 'bg-blue-50 text-blue-700 border-blue-200',
                'dot'   => 'bg-blue-500',
            ],
            self::STATUS_ASSIGNED => [
                'label' => 'Ditugaskan ke Notaris',
                'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'dot'   => 'bg-indigo-500',
            ],
            self::STATUS_IN_PROGRESS => [
                'label' => 'Sedang Diproses',
                'class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'dot'   => 'bg-sky-500',
            ],
            self::STATUS_REVIEW => [
                'label' => 'Verifikasi Dokumen',
                'class' => 'bg-purple-50 text-purple-700 border-purple-200',
                'dot'   => 'bg-purple-500',
            ],
            self::STATUS_COMPLETED => [
                'label' => 'Selesai',
                'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'dot'   => 'bg-emerald-500',
            ],
            self::STATUS_CANCELLED => [
                'label' => 'Dibatalkan',
                'class' => 'bg-rose-50 text-rose-700 border-rose-200',
                'dot'   => 'bg-rose-500',
            ],
            default => [
                'label' => ucfirst($status),
                'class' => 'bg-gray-50 text-gray-700 border-gray-200',
                'dot'   => 'bg-gray-400',
            ],
        };
    }

    public static function getPayoutBadge(string $status): array
    {
        return match ($status) {
            self::PAYOUT_PENDING => [
                'label' => 'Menunggu Approval',
                'class' => 'bg-amber-50 text-amber-700 border-amber-200',
            ],
            self::PAYOUT_APPROVED => [
                'label' => 'Disetujui (Siap Transfer)',
                'class' => 'bg-blue-50 text-blue-700 border-blue-200',
            ],
            self::PAYOUT_PAID => [
                'label' => 'Sudah Ditransfer',
                'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ],
            self::PAYOUT_REJECTED => [
                'label' => 'Ditolak',
                'class' => 'bg-rose-50 text-rose-700 border-rose-200',
            ],
            default => [
                'label' => ucfirst($status),
                'class' => 'bg-gray-50 text-gray-700 border-gray-200',
            ],
        };
    }
}
