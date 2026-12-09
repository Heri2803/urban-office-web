<?php

namespace App\Http\Middleware;

use App\Models\Addendum;
use App\Models\Contract;
use App\Services\ManualContractPreviewService;
use App\Services\PrivateOffice\LeaseService;
use Closure;
use Illuminate\Http\Request;

class ProtectPrivateOfficeDocuments
{
    public function handle(Request $request, Closure $next)
    {
        $contract = $request->route('contract');
        $addendum = $request->route('addendum');
        if (! $contract && $request->route('contractId')) {
            $contract = Contract::find($request->route('contractId'));
        }
        if (! $addendum && $request->route('addendumId')) {
            $addendum = Addendum::find($request->route('addendumId'));
        }
        if ($addendum instanceof Addendum) {
            $contract = $addendum->contract;
        }
        if ($contract instanceof Contract && $contract->type === 'Private Office' && $contract->po_snapshot) {
            app(LeaseService::class)->authorize($contract, $request->user(), $request->is('admin/*'));
            abort_if(! $addendum && $request->is('customer/*') && ManualContractPreviewService::isPendingManualContract($contract), 403);

            // Mengizinkan admin memasang dan menghapus e-materai langsung dari tabel admin kontrak, serta flow customer renewal PO
            if ($request->routeIs('*upload-ematerai*', '*remove-ematerai*', '*po_renew*') || str_contains($request->path(), 'upload-ematerai') || str_contains($request->path(), 'remove-ematerai') || str_contains($request->path(), 'po-renew')) {
                return $next($request);
            }

            abort_unless($request->isMethod('GET'), 409, 'Gunakan halaman kontrak PO untuk perubahan dokumen berversi.');

            return redirect()->route('po.show', $contract);
        }

        return $next($request);
    }
}
