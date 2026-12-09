<?php

namespace App\Repositories\Eloquent;

use App\Constants\NotarisConstants;
use App\Models\NotarisPayout;
use App\Models\NotarisProfile;
use App\Models\NotarisService;
use App\Models\NotarisServiceDocument;
use App\Models\NotarisServiceRequest;
use App\Models\ReferralCode;
use App\Repositories\Contracts\NotarisRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class NotarisRepository implements NotarisRepositoryInterface
{
    // ==========================================================
    // NOTARIS SERVICE REQUESTS
    // ==========================================================

    public function getRequestById(int $id, array $relations = []): ?NotarisServiceRequest
    {
        $defaultRelations = [
            'user:id,name,email,telephone',
            'service:id,name,code,category,base_price,estimated_days',
            'notarisProfile:id,nama_lengkap,email,phone,wilayah_kerja,bank_name,bank_account_number,bank_account_holder',
            'location:id,name',
            'documents',
            'payout',
        ];

        return NotarisServiceRequest::with(array_merge($defaultRelations, $relations))->find($id);
    }

    public function getRequestByNumber(string $number, array $relations = []): ?NotarisServiceRequest
    {
        $defaultRelations = [
            'user:id,name,email,telephone',
            'service:id,name,code,category',
            'notarisProfile:id,nama_lengkap,email,phone,wilayah_kerja,bank_name,bank_account_number,bank_account_holder',
            'documents',
        ];

        return NotarisServiceRequest::with(array_merge($defaultRelations, $relations))
            ->where('request_number', $number)
            ->first();
    }

    public function getRequestByMidtransOrderId(string $orderId): ?NotarisServiceRequest
    {
        return NotarisServiceRequest::with(['user', 'service', 'notarisProfile'])
            ->where(function ($q) use ($orderId) {
                $q->where('midtrans_order_id', $orderId)
                  ->orWhere('request_number', $orderId);
            })
            ->first();
    }

    public function getRequestsForNotaris(int $notarisProfileId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = NotarisServiceRequest::with([
            'user:id,name,email,telephone',
            'service:id,name,code,category',
            'location:id,name',
            'documents',
        ])
        ->where('notaris_profile_id', $notarisProfileId);

        // Filter status
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'active') {
                $query->whereIn('status', [
                    NotarisConstants::STATUS_ASSIGNED,
                    NotarisConstants::STATUS_IN_PROGRESS,
                    NotarisConstants::STATUS_REVIEW,
                ]);
            } else {
                $query->where('status', $filters['status']);
            }
        }

        // Filter pencarian nama customer atau nomor order
        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', $search)
                  ->orWhere('company_name', 'like', $search)
                  ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', $search)->orWhere('email', 'like', $search));
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function getRequestsForCustomer(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return NotarisServiceRequest::with([
            'service:id,name,code,category,estimated_days',
            'notarisProfile:id,nama_lengkap,wilayah_kerja',
            'documents',
        ])
        ->where('user_id', $userId)
        ->orderBy('created_at', 'desc')
        ->paginate($perPage);
    }

    public function getAllRequests(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = NotarisServiceRequest::with([
            'user:id,name,email,telephone',
            'service:id,name,code,category',
            'notarisProfile:id,nama_lengkap,wilayah_kerja',
            'location:id,name',
        ]);

        if (!empty($filters['status'])) {
            if (in_array($filters['status'], ['review', 'waiting_approval'])) {
                $query->whereIn('status', ['review', 'waiting_approval']);
            } else {
                $query->where('status', $filters['status']);
            }
        }

        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if (!empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        if (!empty($filters['notaris_profile_id'])) {
            $query->where('notaris_profile_id', $filters['notaris_profile_id']);
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', $search)
                  ->orWhere('company_name', 'like', $search)
                  ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', $search));
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function createRequest(array $attributes): NotarisServiceRequest
    {
        return NotarisServiceRequest::create($attributes);
    }

    public function updateRequest(NotarisServiceRequest $request, array $attributes): bool
    {
        return $request->update($attributes);
    }

    // ==========================================================
    // KATALOG LAYANAN (SERVICES)
    // ==========================================================

    public function getActiveServices(?string $category = null): Collection
    {
        $query = NotarisService::active();

        if ($category) {
            $query->byCategory($category);
        }

        return $query->get();
    }

    public function getServiceByCode(string $code): ?NotarisService
    {
        return NotarisService::where('code', $code)->first();
    }

    public function getServiceById(int $id): ?NotarisService
    {
        return NotarisService::with('servicePrice')->find($id);
    }

    // ==========================================================
    // PROFIL NOTARIS (PROFILES)
    // ==========================================================

    public function getProfileById(int $id, array $relations = []): ?NotarisProfile
    {
        return NotarisProfile::with(array_merge(['user:id,name,email'], $relations))->find($id);
    }

    public function getProfileByReferralCode(string $code): ?NotarisProfile
    {
        $referral = ReferralCode::where('code', $code)
            ->where('referrer_type', NotarisProfile::class)
            ->active()
            ->first();

        return $referral && $referral->referrer instanceof NotarisProfile
            ? $referral->referrer
            : null;
    }

    public function getAllProfiles(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = NotarisProfile::withCount(['requests', 'payouts']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', $search)
                  ->orWhere('email', 'like', $search)
                  ->orWhere('nomor_sk', 'like', $search)
                  ->orWhere('wilayah_kerja', 'like', $search);
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function getApprovedNotaries(): Collection
    {
        return NotarisProfile::where('status', NotarisConstants::PROFILE_STATUS_APPROVED)
            ->orderBy('nama_lengkap', 'asc')
            ->get(['id', 'nama_lengkap', 'email', 'phone', 'wilayah_kerja', 'fee_share']);
    }

    public function createProfile(array $attributes): NotarisProfile
    {
        return NotarisProfile::create($attributes);
    }

    public function updateProfile(NotarisProfile $profile, array $attributes): bool
    {
        return $profile->update($attributes);
    }

    // ==========================================================
    // DOKUMEN (DOCUMENTS)
    // ==========================================================

    public function storeDocument(array $attributes): NotarisServiceDocument
    {
        return NotarisServiceDocument::create($attributes);
    }

    public function getDocumentById(int $id): ?NotarisServiceDocument
    {
        return NotarisServiceDocument::find($id);
    }

    public function deleteDocument(NotarisServiceDocument $document): bool
    {
        return $document->delete();
    }

    // ==========================================================
    // PENCAIRAN KOMISI (PAYOUTS)
    // ==========================================================

    public function getPayoutsForNotaris(int $notarisProfileId, int $perPage = 15): LengthAwarePaginator
    {
        return NotarisPayout::with(['serviceRequest:id,request_number,company_name', 'approvedBy:id,name'])
            ->where('notaris_profile_id', $notarisProfileId)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function getAllPayouts(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = NotarisPayout::with(['notarisProfile:id,nama_lengkap,email,bank_name,bank_account_number,bank_account_holder']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function createPayout(array $attributes): NotarisPayout
    {
        return NotarisPayout::create($attributes);
    }

    public function updatePayout(NotarisPayout $payout, array $attributes): bool
    {
        return $payout->update($attributes);
    }

    // ==========================================================
    // STATISTIK DASHBOARD (OPTIMASI AGREGASI DATABASE)
    // ==========================================================

    public function getDashboardMetrics(int $notarisProfileId): array
    {
        $requests = NotarisServiceRequest::where('notaris_profile_id', $notarisProfileId);

        $totalRequests = (clone $requests)->count();

        $activeRequests = (clone $requests)->whereIn('status', [
            NotarisConstants::STATUS_ASSIGNED,
            NotarisConstants::STATUS_IN_PROGRESS,
            NotarisConstants::STATUS_REVIEW,
            NotarisConstants::STATUS_PAID,
            'waiting_approval',
        ])->count();

        $completedRequests = (clone $requests)->where('status', NotarisConstants::STATUS_COMPLETED)->count();

        $totalEarned = (float) (clone $requests)->where('status', NotarisConstants::STATUS_COMPLETED)->sum('notaris_fee');

        $profile = NotarisProfile::with('user')->find($notarisProfileId);
        if ($profile) {
            $totalEarned += (float) $profile->referral_earnings;
        }

        $paidPayouts = (float) NotarisPayout::where('notaris_profile_id', $notarisProfileId)
            ->where('status', NotarisConstants::PAYOUT_PAID)
            ->sum('amount');

        $pendingPayouts = (float) NotarisPayout::where('notaris_profile_id', $notarisProfileId)
            ->where('status', NotarisConstants::PAYOUT_PENDING)
            ->sum('amount');

        $availableBalance = max(0, $totalEarned - ($paidPayouts + $pendingPayouts));

        return [
            'active_requests'    => $activeRequests,
            'total_requests'     => $totalRequests,
            'completed_requests' => $completedRequests,
            'total_earned'       => $totalEarned,
            'paid_payouts'       => $paidPayouts,
            'pending_payouts'    => $pendingPayouts,
            'available_balance'  => $availableBalance,

            // Aliases for compatibility
            'active_orders'      => $activeRequests,
            'completed_orders'   => $completedRequests,
            'total_earnings'     => $totalEarned,
            'paid_out'           => $paidPayouts,
            'pending_payout'     => $pendingPayouts,
        ];
    }

    public function getNotarisDashboardStats(int $notarisProfileId): array
    {
        return $this->getDashboardMetrics($notarisProfileId);
    }

    public function getAdminOverviewStats(): array
    {
        return [
            'total_requests'     => NotarisServiceRequest::count(),
            'pending_assignment' => NotarisServiceRequest::where('status', NotarisConstants::STATUS_PAID)->whereNull('notaris_profile_id')->count(),
            'in_progress'        => NotarisServiceRequest::whereIn('status', [NotarisConstants::STATUS_ASSIGNED, NotarisConstants::STATUS_IN_PROGRESS, NotarisConstants::STATUS_REVIEW])->count(),
            'completed'          => NotarisServiceRequest::where('status', NotarisConstants::STATUS_COMPLETED)->count(),
            'total_turnover'     => (float) NotarisServiceRequest::where('payment_status', NotarisConstants::PAYMENT_PAID)->sum('total_package_price'),
            'total_urban_margin' => (float) NotarisServiceRequest::where('status', NotarisConstants::STATUS_COMPLETED)->sum('urban_fee'),
        ];
    }
}
