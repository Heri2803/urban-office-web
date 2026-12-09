<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Models\BonusRule;
use App\Models\UserBonus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BonusManagementController extends Controller
{
    use ScopesByLocation;

    /**
     * Pastikan hanya superadmin sementara (dari config) yang boleh mengubah paket
     * bonus. Admin biasa & finance hanya read-only. Mengembalikan JsonResponse 403
     * bila tidak berhak, atau null bila lolos.
     */
    protected function denyIfNotSuperadmin()
    {
        if (!$this->isSuperadminSubstitute()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya superadmin yang dapat mengubah paket bonus.',
            ], 403);
        }

        return null;
    }

    /**
     * GET /admin/bonus/page
     * Halaman UI Bonus Meeting (paket read-only + monitoring + claim).
     */
    public function page()
    {
        return view('layouts.admin.bonus-management', [
            'canManage' => $this->isSuperadminSubstitute(),
        ]);
    }

    /**
     * GET /admin/bonus/rules/{id}
     * Detail satu bonus rule.
     */
    public function show($id)
    {
        $rule = BonusRule::with('serviceCategory')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $rule,
        ]);
    }

    /**
     * GET /admin/bonus/rules
     * List semua bonus rules (read-only untuk semua admin).
     */
    public function index()
    {
        $rules = BonusRule::with(['creator', 'serviceCategory'])
            ->orderBy('bonus_type')
            ->orderBy('min_gross_amount')
            ->get();

        return response()->json([
            'success'      => true,
            'data'         => $rules,
            'can_manage'   => $this->isSuperadminSubstitute(),
        ]);
    }

    /**
     * POST /admin/bonus/rules
     * Tambah bonus rule baru (superadmin only).
     */
    public function store(Request $request)
    {
        if ($deny = $this->denyIfNotSuperadmin()) {
            return $deny;
        }

        $validated = $request->validate([
            'name'                => 'required|string|max:255',
            'service_category_id' => 'nullable|exists:service_categories,id',
            'bonus_type'          => 'required|in:one_time,monthly',
            'room_type_trigger'   => 'nullable|string|max:255',
            'min_gross_amount'    => 'nullable|integer|min:0',
            'bonus_hours'         => 'required_if:bonus_type,one_time|nullable|integer|min:1',
            'monthly_quota_hours' => 'required_if:bonus_type,monthly|nullable|integer|min:1',
            'duration_months'     => 'required_if:bonus_type,monthly|nullable|integer|min:1',
            'valid_days'          => 'nullable|integer|min:1',
            'is_active'           => 'boolean',
        ]);

        $validated['room_type_trigger'] = $validated['room_type_trigger'] ?? 'Virtual Office';
        $validated['min_gross_amount']  = $validated['min_gross_amount'] ?? 0;
        $validated['bonus_hours']       = $validated['bonus_hours'] ?? 0;
        $validated['valid_days']        = $validated['valid_days'] ?? 30;
        $validated['created_by']        = Auth::id();

        $rule = BonusRule::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Bonus rule created successfully',
            'data'    => $rule,
        ], 201);
    }

    /**
     * PUT /admin/bonus/rules/{id}
     * Update bonus rule (superadmin only).
     */
    public function update(Request $request, $id)
    {
        if ($deny = $this->denyIfNotSuperadmin()) {
            return $deny;
        }

        $rule = BonusRule::findOrFail($id);

        $validated = $request->validate([
            'name'                => 'sometimes|string|max:255',
            'service_category_id' => 'sometimes|nullable|exists:service_categories,id',
            'bonus_type'          => 'sometimes|in:one_time,monthly',
            'min_gross_amount'    => 'sometimes|integer|min:0',
            'bonus_hours'         => 'sometimes|nullable|integer|min:1',
            'monthly_quota_hours' => 'sometimes|nullable|integer|min:1',
            'duration_months'     => 'sometimes|nullable|integer|min:1',
            'valid_days'          => 'sometimes|integer|min:1',
            'is_active'           => 'sometimes|boolean',
        ]);

        $rule->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Bonus rule updated successfully',
            'data'    => $rule,
        ]);
    }

    /**
     * DELETE /admin/bonus/rules/{id}
     * Hapus bonus rule (soft delete, superadmin only).
     */
    public function destroy($id)
    {
        if ($deny = $this->denyIfNotSuperadmin()) {
            return $deny;
        }

        $rule = BonusRule::findOrFail($id);
        $rule->delete();

        return response()->json([
            'success' => true,
            'message' => 'Bonus rule deleted successfully',
        ]);
    }

    /**
     * POST /admin/bonus/manual-add
     * Admin beri bonus manual ke customer (selalu one_time).
     */
    public function manualAddBonus(Request $request)
    {
        $validated = $request->validate([
            'user_id'     => 'required|exists:users,id',
            'bonus_hours' => 'required|integer|min:1',
            'valid_days'  => 'required|integer|min:1',
            'notes'       => 'nullable|string',
        ]);

        if (!$this->canBypassLocation()) {
            $adminLoc = optional(Auth::user())->location_id;
            if (!$adminLoc) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda tidak memiliki lokasi cabang.',
                ], 403);
            }

            $hasBranchTx = \App\Models\Transaction::where('user_id', $validated['user_id'])
                ->where('location_id', $adminLoc)
                ->exists();

            $customer = User::find($validated['user_id']);
            $sameLoc = $customer && (int) $customer->location_id === (int) $adminLoc;

            if (!$hasBranchTx && !$sameLoc) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer tidak terdaftar di lokasi cabang Anda.',
                ], 403);
            }
        }

        $bonus = UserBonus::create([
            'user_id'             => $validated['user_id'],
            'bonus_type'          => 'one_time',
            'bonus_hours_total'   => $validated['bonus_hours'],
            'bonus_hours_used'    => 0,
            'monthly_quota_hours' => null,
            'valid_until'         => now()->addDays($validated['valid_days']),
            'status'              => 'active',
            'notes'               => $validated['notes'] ?? 'Bonus dari admin',
            'created_by'          => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bonus added successfully',
            'data'    => $bonus,
        ], 201);
    }
}
