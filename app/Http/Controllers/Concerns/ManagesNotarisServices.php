<?php

namespace App\Http\Controllers\Concerns;

use App\Constants\NotarisConstants;
use App\Models\NotarisService as NotarisServiceModel;
use App\Models\ServicePrice;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

trait ManagesNotarisServices
{
    /**
     * Pastikan aktor adalah finance atau superadmin (defense-in-depth).
     */
    protected function authorizeNotarisServiceManager(): void
    {
        abort_unless(
            auth()->check() && in_array(auth()->user()->role, ['finance', 'superadmin'], true),
            403,
            'Forbidden. Akses khusus untuk Finance dan Superadmin.'
        );
    }

    /**
     * Kumpulkan dataset katalog layanan notaris & tarif untuk view Finance/Superadmin.
     */
    protected function buildNotarisServicesViewData(Request $request): array
    {
        $category = $request->query('category');
        $search   = $request->query('search');
        $perPage  = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [5, 10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $hasManualFlag = Schema::hasColumn('notaris_services', 'show_in_manual_invoice');

        $columns = [
            'id', 'code', 'name', 'category', 'description',
            'base_price', 'official_fee', 'service_price_id', 'notaris_fee',
            'estimated_days', 'required_docs', 'is_active', 'sort_order',
            'created_at', 'updated_at',
        ];
        if ($hasManualFlag) {
            $columns[] = 'show_in_manual_invoice';
        }

        $query = NotarisServiceModel::select($columns)
            ->with(['servicePrice.roomType', 'servicePrice.location', 'servicePrice.room'])
            ->withCount('requests');

        if ($category && $category !== 'all') {
            $query->where('category', $category);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $services = $query->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $counts = [
            'all'            => NotarisServiceModel::count(),
            'active'         => NotarisServiceModel::where('is_active', true)->count(),
            'inactive'       => NotarisServiceModel::where('is_active', false)->count(),
            'manual_invoice' => $hasManualFlag
                ? NotarisServiceModel::where('is_active', true)->where('show_in_manual_invoice', true)->count()
                : 0,
        ];

        $categories = [
            NotarisConstants::CATEGORY_BUNDLING,
            NotarisConstants::CATEGORY_PERIZINAN,
            NotarisConstants::CATEGORY_AKTA,
            NotarisConstants::CATEGORY_SURAT,
            NotarisConstants::CATEGORY_DOKUMEN,
            NotarisConstants::CATEGORY_PAJAK,
        ];

        $masterPrices = ServicePrice::with(['roomType', 'location', 'room'])
            ->whereNull('parent_id')
            ->where(function ($q) {
                $q->where('request_status', 'active')
                    ->orWhereNull('request_status');
            })
            ->orderBy('room_type_id')
            ->get()
            ->map(function ($mp) {
                $loc   = $mp->location->name ?? ($mp->room->location->name ?? 'Semua Lokasi');
                $type  = $mp->roomType->name ?? 'Layanan Space';
                $room  = $mp->room->room_number ?? ($mp->room->name ?? null);
                $dur   = $mp->duration . ' ' . ($mp->duration_type ?? '');
                $title = $type . ($room ? " - Ruang {$room}" : '') . " ({$loc}) [{$dur}]";

                return [
                    'id'              => $mp->id,
                    'room_type'       => $type,
                    'room_name'       => $room,
                    'location'        => $loc,
                    'duration'        => $dur,
                    'base_price'      => (float) $mp->base_price,
                    'formatted_price' => 'Rp ' . number_format($mp->base_price, 0, ',', '.'),
                    'label'           => $title,
                ];
            });

        return compact('services', 'counts', 'categories', 'category', 'search', 'perPage', 'masterPrices');
    }

    public function storeService(Request $request)
    {
        $this->authorizeNotarisServiceManager();

        $validated = $this->validateNotarisServicePayload($request);
        NotarisServiceModel::create($validated);

        return back()->with('success', "Layanan '{$validated['name']}' berhasil ditambahkan.");
    }

    public function updateService(Request $request, $id)
    {
        $this->authorizeNotarisServiceManager();

        $service   = NotarisServiceModel::findOrFail($id);
        $validated = $this->validateNotarisServicePayload($request, $service->id);
        $service->update($validated);

        return back()->with('success', "Layanan '{$service->name}' berhasil diperbarui.");
    }

    public function destroyService($id)
    {
        $this->authorizeNotarisServiceManager();

        $service = NotarisServiceModel::withCount('requests')->findOrFail($id);

        if ($service->requests_count > 0) {
            return back()->with('error', "Layanan '{$service->name}' tidak bisa dihapus karena memiliki {$service->requests_count} pesanan notaris terkait. Nonaktifkan saja.");
        }

        if (Schema::hasColumn('transactions', 'bundling_notaris_service_id')
            && Transaction::withoutGlobalScopes()->where('bundling_notaris_service_id', $service->id)->exists()
        ) {
            return back()->with('error', "Layanan '{$service->name}' sudah terhubung dengan transaksi invoice manual. Nonaktifkan saja agar data historis tetap aman.");
        }

        $service->delete();

        return back()->with('success', "Layanan '{$service->name}' berhasil dihapus.");
    }

    public function toggleService($id)
    {
        $this->authorizeNotarisServiceManager();

        $service = NotarisServiceModel::findOrFail($id);
        $service->update(['is_active' => ! $service->is_active]);

        $label = $service->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Layanan '{$service->name}' berhasil {$label}.");
    }

    protected function validateNotarisServicePayload(Request $request, ?int $ignoreId = null): array
    {
        $uniqueCodeRule = 'required|string|max:50|unique:notaris_services,code' . ($ignoreId ? ',' . $ignoreId : '');

        $validated = $request->validate([
            'code'                   => $uniqueCodeRule,
            'name'                   => 'required|string|max:255',
            'category'               => 'required|string|in:bundling,perizinan,akta,surat,dokumen,pajak',
            'description'            => 'nullable|string|max:1000',
            'base_price'             => 'required|numeric|min:0',
            'official_fee'           => 'nullable|numeric|min:0',
            'service_price_id'       => 'nullable|exists:service_prices,id',
            'notaris_fee'            => 'nullable|numeric|min:0',
            'estimated_days'         => 'required|integer|min:1',
            'required_docs'          => 'nullable|array',
            'required_docs.*'        => 'nullable|string|max:255',
            'is_active'              => 'nullable|boolean',
            'show_in_manual_invoice' => 'nullable|boolean',
            'sort_order'             => 'nullable|integer|min:0',
        ]);

        $validated['official_fee']  = (float) $request->input('official_fee', 0);
        $validated['required_docs'] = $this->filterServiceDocs($request->input('required_docs'));
        $validated['is_active']     = $request->boolean('is_active', true);
        $validated['sort_order']    = (int) ($validated['sort_order'] ?? 0);

        if (Schema::hasColumn('notaris_services', 'show_in_manual_invoice')) {
            $validated['show_in_manual_invoice'] = $request->boolean('show_in_manual_invoice', false);
        } else {
            unset($validated['show_in_manual_invoice']);
        }

        if ($request->input('category') === NotarisConstants::CATEGORY_BUNDLING) {
            $request->validate([
                'service_price_id' => 'required|exists:service_prices,id',
                'notaris_fee'      => 'required|numeric|min:1000',
            ], [
                'service_price_id.required' => 'Untuk paket Bundling, wajib memilih layanan Space / Virtual Office dari Master Price.',
                'service_price_id.exists'   => 'Layanan Master Price yang dipilih tidak valid.',
                'notaris_fee.required'      => 'Untuk paket Bundling, Biaya Jasa Murni Notaris wajib diisi.',
                'notaris_fee.min'           => 'Biaya Jasa Murni Notaris minimal Rp 1.000.',
            ]);

            $masterPrice = ServicePrice::findOrFail($request->input('service_price_id'));
            $notarisFee  = (float) $request->input('notaris_fee');

            $validated['service_price_id'] = $masterPrice->id;
            $validated['notaris_fee']      = $notarisFee;
            $validated['base_price']       = $notarisFee + (float) $masterPrice->base_price;
        } else {
            $validated['service_price_id'] = null;
            $validated['notaris_fee']      = null;
        }

        return $validated;
    }

    private function filterServiceDocs(?array $docs): ?array
    {
        if (empty($docs)) {
            return null;
        }

        $filtered = array_values(array_filter(array_map('trim', $docs), fn ($v) => $v !== ''));

        return count($filtered) > 0 ? $filtered : null;
    }
}
