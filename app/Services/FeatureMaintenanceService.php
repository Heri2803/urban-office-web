<?php

namespace App\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

class FeatureMaintenanceService
{
    /**
     * Memeriksa apakah suatu fitur sedang dalam mode pemeliharaan (maintenance).
     */
    public function isFeatureInMaintenance(string $featureKey): bool
    {
        $feature = config("maintenance.features.{$featureKey}");

        if (!$feature) {
            return false;
        }

        return (bool) ($feature['enabled'] ?? false);
    }

    /**
     * Mengambil data konfigurasi fitur tertentu.
     */
    public function getFeature(string $featureKey): ?array
    {
        return config("maintenance.features.{$featureKey}");
    }

    /**
     * Memeriksa apakah user atau request saat ini berhak melewati (bypass) proteksi maintenance.
     */
    public function canBypass(
        string $featureKey,
        ?Authenticatable $user = null,
        ?Request $request = null
    ): bool {
        // Token bypass is a non-production testing aid only. Production bypass
        // must always be tied to an authenticated, explicitly configured user.
        $secretToken = config('maintenance.global_bypass.secret_token');
        if (! app()->environment('production') && is_string($secretToken) && strlen($secretToken) >= 32) {
            $provided = $request?->query('bypass_token');
            if (is_string($provided) && hash_equals($secretToken, $provided)) {
                // Simpan token di session agar request berikutnya tetap lolos bypass
                if (session()) {
                    session(['maintenance_bypass_token_hash' => hash('sha256', $secretToken)]);
                }
                return true;
            }

            $sessionHash = session()?->get('maintenance_bypass_token_hash');
            if (is_string($sessionHash) && hash_equals(hash('sha256', $secretToken), $sessionHash)) {
                return true;
            }
        }

        // Jika tidak ada user yang terotentikasi, bypass berbasis akun tidak bisa dipenuhi
        if (!$user) {
            return false;
        }

        $userId = (int) $user->getAuthIdentifier();
        $userEmail = strtolower(trim((string) ($user->email ?? '')));
        $userRole = strtolower(trim((string) ($user->role ?? '')));

        // 2. Cek Global Bypass
        $globalBypass = config('maintenance.global_bypass', []);

        // Cek ID User Global
        $globalUserIds = array_map('intval', (array) ($globalBypass['user_ids'] ?? []));
        if (in_array($userId, $globalUserIds, true)) {
            return true;
        }

        // Cek Email Global
        $globalEmails = array_map(fn($e) => strtolower(trim($e)), (array) ($globalBypass['emails'] ?? []));
        if ($userEmail && in_array($userEmail, $globalEmails, true)) {
            return true;
        }

        // Cek Role Global (default: superadmin)
        $globalRoles = array_map(fn($r) => strtolower(trim($r)), (array) ($globalBypass['roles'] ?? []));
        if ($userRole && in_array($userRole, $globalRoles, true)) {
            return true;
        }

        // 3. Cek Specific Feature Bypass
        $feature = $this->getFeature($featureKey);
        if ($feature) {
            // Cek ID User Khusus Fitur
            $featureUserIds = array_map('intval', (array) ($feature['allowed_user_ids'] ?? []));
            if (in_array($userId, $featureUserIds, true)) {
                return true;
            }

            // Cek Email Khusus Fitur
            $featureEmails = array_map(fn($e) => strtolower(trim($e)), (array) ($feature['allowed_emails'] ?? []));
            if ($userEmail && in_array($userEmail, $featureEmails, true)) {
                return true;
            }

            // Cek Role Khusus Fitur
            $featureRoles = array_map(fn($r) => strtolower(trim($r)), (array) ($feature['allowed_roles'] ?? []));
            if ($userRole && in_array($userRole, $featureRoles, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mengambil nomor WhatsApp kontak bantuan default atau fitur.
     */
    public function getContactWa(?string $featureKey = null): string
    {
        if ($featureKey) {
            $feature = $this->getFeature($featureKey);
            if (!empty($feature['contact_wa'])) {
                return (string) $feature['contact_wa'];
            }
        }

        return (string) config('maintenance.default_contact_wa', '628123456789');
    }
}
