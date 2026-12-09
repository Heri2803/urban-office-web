<?php

namespace App\Http\Middleware;

use App\Services\FeatureMaintenanceService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class CheckFeatureMaintenance
{
    protected FeatureMaintenanceService $maintenanceService;

    public function __construct(FeatureMaintenanceService $maintenanceService)
    {
        $this->maintenanceService = $maintenanceService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $featureKey  Kunci fitur pada config/maintenance.php (misal: 'booking', 'mitra')
     * @return mixed
     */
    public function handle(Request $request, Closure $next, string $featureKey)
    {
        // 1. Cek apakah fitur tersebut sedang aktif mode maintenance-nya
        if (!$this->maintenanceService->isFeatureInMaintenance($featureKey)) {
            return $next($request);
        }

        // 2. Cek apakah user atau request ini berhak melakukan bypass
        $user = Auth::user();
        if ($this->maintenanceService->canBypass($featureKey, $user, $request)) {
            // User tester lolos bypass!
            // Bagikan info bypass ke view agar komponen bisa menampilkan indikator floating
            $feature = $this->maintenanceService->getFeature($featureKey);
            view()->share('maintenanceBypassActive', true);
            view()->share('maintenanceBypassFeature', $feature);

            return $next($request);
        }

        // 3. User TIDAK berhak bypass -> Block akses ke halaman
        $feature = $this->maintenanceService->getFeature($featureKey);
        $maintenanceData = [
            'feature_key'    => $featureKey,
            'feature_name'   => $feature['name'] ?? 'Fitur Aplikasi',
            'title'          => $feature['title'] ?? 'Sedang Dalam Pemeliharaan',
            'message'        => $feature['message'] ?? 'Fitur ini sedang dalam pemeliharaan berkala untuk peningkatan kualitas layanan.',
            'estimated_time' => $feature['estimated_time'] ?? null,
            'contact_wa'     => $this->maintenanceService->getContactWa($featureKey),
        ];

        // Respon jika request berbasis JSON / AJAX API
        if ($request->expectsJson() || $request->isXmlHttpRequest()) {
            return response()->json([
                'status'      => 'maintenance',
                'success'     => false,
                'maintenance' => true,
                'message'     => $maintenanceData['message'],
                'data'        => $maintenanceData,
            ], 503);
        }

        // Simpan flash session secara eksplisit
        session()->flash('maintenance_blocked', $maintenanceData);

        // Cek URL referer (halaman sebelumnya)
        $referer = $request->header('referer') ?: url()->previous();
        $currentUrl = $request->fullUrl();

        // Tentukan target URL tujuan redirect
        $targetUrl = null;
        if ($referer && $referer !== $currentUrl && !str_contains($referer, $request->url()) && !str_contains($referer, '/ref/')) {
            $targetUrl = $referer;
        } else {
            $redirectRoute = $feature['redirect_route'] ?? 'dashboard.home';
            if (Auth::check() && Route::has($redirectRoute)) {
                $targetUrl = route($redirectRoute);
            } elseif (Route::has('beforelogin')) {
                $targetUrl = route('beforelogin');
            } elseif (Route::has('login')) {
                $targetUrl = route('login');
            }
        }

        if ($targetUrl) {
            // Berikan query parameter maintenance=nama_fitur sebagai fallback jika session drop saat redirect
            $separator = str_contains($targetUrl, '?') ? '&' : '?';
            $finalRedirectUrl = $targetUrl . $separator . 'maintenance=' . urlencode($featureKey);

            return redirect()->to($finalRedirectUrl)->with('maintenance_blocked', $maintenanceData);
        }

        // Jika belum login atau route tidak ada, tampilkan halaman blokir maintenance langsung
        return response()->view('layouts.maintenance-blocked', [
            'maintenance' => $maintenanceData,
        ], 503);
    }
}
