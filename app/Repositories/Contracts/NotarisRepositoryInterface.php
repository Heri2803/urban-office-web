<?php

namespace App\Repositories\Contracts;

use App\Models\NotarisPayout;
use App\Models\NotarisProfile;
use App\Models\NotarisService;
use App\Models\NotarisServiceDocument;
use App\Models\NotarisServiceRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface NotarisRepositoryInterface
{
    // ==========================================================
    // NOTARIS SERVICE REQUESTS (TRANSAKSI LAYANAN)
    // ==========================================================

    public function getRequestById(int $id, array $relations = []): ?NotarisServiceRequest;

    public function getRequestByNumber(string $number, array $relations = []): ?NotarisServiceRequest;

    public function getRequestByMidtransOrderId(string $orderId): ?NotarisServiceRequest;

    public function getRequestsForNotaris(int $notarisProfileId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getRequestsForCustomer(int $userId, int $perPage = 15): LengthAwarePaginator;

    public function getAllRequests(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function createRequest(array $attributes): NotarisServiceRequest;

    public function updateRequest(NotarisServiceRequest $request, array $attributes): bool;

    // ==========================================================
    // KATALOG LAYANAN (SERVICES)
    // ==========================================================

    public function getActiveServices(?string $category = null): Collection;

    public function getServiceByCode(string $code): ?NotarisService;

    public function getServiceById(int $id): ?NotarisService;

    // ==========================================================
    // PROFIL NOTARIS (PROFILES)
    // ==========================================================

    public function getProfileById(int $id, array $relations = []): ?NotarisProfile;

    public function getProfileByReferralCode(string $code): ?NotarisProfile;

    public function getAllProfiles(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getApprovedNotaries(): Collection;

    public function createProfile(array $attributes): NotarisProfile;

    public function updateProfile(NotarisProfile $profile, array $attributes): bool;

    // ==========================================================
    // DOKUMEN (DOCUMENTS)
    // ==========================================================

    public function storeDocument(array $attributes): NotarisServiceDocument;

    public function getDocumentById(int $id): ?NotarisServiceDocument;

    public function deleteDocument(NotarisServiceDocument $document): bool;

    // ==========================================================
    // PENCAIRAN KOMISI (PAYOUTS)
    // ==========================================================

    public function getPayoutsForNotaris(int $notarisProfileId, int $perPage = 15): LengthAwarePaginator;

    public function getAllPayouts(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function createPayout(array $attributes): NotarisPayout;

    public function updatePayout(NotarisPayout $payout, array $attributes): bool;

    // ==========================================================
    // STATISTIK & METRICS
    // ==========================================================

    public function getDashboardMetrics(int $notarisProfileId): array;

    public function getNotarisDashboardStats(int $notarisProfileId): array;

    public function getAdminOverviewStats(): array;
}
