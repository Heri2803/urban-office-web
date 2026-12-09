<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Models\CafeVoucherClaim;
use App\Services\CafeVoucherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CafeVoucherController extends Controller
{
    public function __construct(
        protected CafeVoucherService $voucherService
    ) {}

    /**
     * GET /api/customer/cafe-vouchers/eligible
     */
    public function eligible(Request $request)
    {
        $claimLocation = $this->voucherService->voucherClaimLocation(
            $request->filled('location_id') ? $request->integer('location_id') : null
        );
        $vouchers = $this->voucherService->eligibleVouchersForUser(
            (int) Auth::id(),
            [],
            null,
            $claimLocation
        );

        return response()->json([
            'success' => true,
            'pool' => $this->voucherService->monthlyPoolSummary($claimLocation),
            'data' => $vouchers,
        ]);
    }

    /**
     * GET /api/customer/cafe-vouchers/claims
     */
    public function claims()
    {
        $claims = CafeVoucherClaim::with(['userVoucher.rule', 'location:id,name', 'cafeTransaction:id,order_id,cafe_kitchen_status'])
            ->whereHas('userVoucher', fn ($q) => $q->where('user_id', Auth::id()))
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $claims,
        ]);
    }
}
