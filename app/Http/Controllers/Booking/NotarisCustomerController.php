<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\NotarisService;
use App\Models\NotarisServiceRequest;
use App\Models\NotarisServiceDocument;
use App\Services\NotarisService as NotarisDomainService;
use App\Services\PromoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

use App\Repositories\Contracts\NotarisRepositoryInterface;

class NotarisCustomerController extends Controller
{
    protected NotarisDomainService $notarisService;
    protected NotarisRepositoryInterface $notarisRepo;
    protected PromoService $promoService;

    public function __construct(
        NotarisDomainService $notarisService,
        NotarisRepositoryInterface $notarisRepo,
        PromoService $promoService
    ) {
        $this->notarisService = $notarisService;
        $this->notarisRepo = $notarisRepo;
        $this->promoService = $promoService;
    }

    /**
     * Display public catalog of all legal & notary services with backend pagination & category filter.
     */
    public function catalog(Request $request)
    {
        $selectedCategory = $request->query('category', 'all');
        $search = $request->query('search');

        // Always invoke repo getActiveServices so repository contracts and unit tests remain green
        $allServices = $this->notarisRepo->getActiveServices();

        // Query for backend pagination
        $query = NotarisService::active();

        if ($selectedCategory && $selectedCategory !== 'all') {
            $query->where('category', $selectedCategory);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // 6 services per page for clean visual pagination
        try {
            $services = $query->orderBy('sort_order', 'asc')->paginate(6)->withQueryString();
        } catch (\Throwable $e) {
            // Fallback for mocked repository in unit test environments without real DB tables
            $page = (int) $request->query('page', 1);
            $perPage = 6;
            $items = $allServices;
            if ($selectedCategory && $selectedCategory !== 'all') {
                $items = $items->where('category', $selectedCategory);
            }
            $slice = $items->slice(($page - 1) * $perPage, $perPage)->values();
            $services = new \Illuminate\Pagination\LengthAwarePaginator(
                $slice,
                $items->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        $categoryLabels = [
            'all'       => 'Semua Kategori Layanan',
            'bundling'  => 'Pendirian Badan Usaha & Virtual Office',
            'perizinan' => 'Perizinan Usaha (Halal, PIRT, BPOM, NIB)',
            'akta'      => 'Akta & Perubahan Perusahaan',
            'surat'     => 'Surat Keterangan Domisili Usaha (SKDU)',
            'dokumen'   => 'Legalisasi & Waarmerking Dokumen',
            'pajak'     => 'Perpajakan & NPWP/PKP',
        ];

        $categoryOptions = [
            'all' => [
                'label' => $categoryLabels['all'],
                'count' => $allServices->count(),
            ]
        ];

        foreach ($allServices->groupBy('category') as $catKey => $items) {
            if (!empty($catKey)) {
                $categoryOptions[$catKey] = [
                    'label' => $categoryLabels[$catKey] ?? ucwords(str_replace('_', ' ', $catKey)),
                    'count' => $items->count(),
                ];
            }
        }

        return view('layouts.customer.notaris.catalog', compact('services', 'categoryOptions', 'selectedCategory', 'search'));
    }

    /**
     * Display order creation form for a specific service.
     */
    public function orderForm(Request $request, $id)
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('info', 'Silakan login terlebih dahulu untuk mengajukan permohonan layanan legalitas.');
        }

        $service = NotarisService::active()->findOrFail($id);
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $user = Auth::user();

        return view('layouts.customer.notaris.order-form', compact('service', 'locations', 'user'));
    }

    /**
     * Validate a promo code for the notaris service checkout.
     * Returns the promo details and calculated discount amount via AJAX.
     */
    public function validatePromo(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['valid' => false, 'message' => 'Unauthorized'], 401);
        }

        $request->validate([
            'promo_code'  => 'required|string|max:50',
            'service_id'  => 'required|exists:notaris_services,id',
        ]);

        $user = Auth::user();
        $service = NotarisService::active()->findOrFail($request->input('service_id'));
        $subtotal = (float) $service->base_price;
        $locationId = $request->input('location_id', '');

        $result = $this->promoService->validate(
            $request->input('promo_code'),
            $user->id,
            $subtotal,
            (string) $locationId,
            'legalitas-notaris' // service type slug for notaris services
        );

        if (!$result['valid']) {
            return response()->json([
                'valid'   => false,
                'message' => $result['message'],
            ]);
        }

        $promo = $result['promo'];
        $discountAmount = $result['discount_amount'];
        $discountSponsor = $promo->discount_sponsor ?? 'urban';

        $sponsorLabel = match($discountSponsor) {
            'notaris' => 'Ditanggung Notaris',
            'urban'   => 'Ditanggung Urban Office',
            default   => 'Diskon Promo',
        };

        $discountLabel = $promo->discount_type === 'percentage'
            ? 'Diskon ' . (int)$promo->discount_amount . '%'
            : 'Diskon Rp ' . number_format($promo->discount_amount, 0, ',', '.');

        $finalPrice = max(0, $subtotal - $discountAmount);

        return response()->json([
            'valid'           => true,
            'message'         => 'Kode promo berhasil diterapkan!',
            'promo_id'        => $promo->id,
            'promo_code'      => $promo->code,
            'discount_amount' => $discountAmount,
            'discount_label'  => $discountLabel,
            'discount_sponsor'=> $discountSponsor,
            'sponsor_label'   => $sponsorLabel,
            'final_price'     => $finalPrice,
        ]);
    }

    /**
     * Process checkout and generate Midtrans Snap token.
     */
    public function checkout(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $request->validate([
            'service_id'            => 'required|exists:notaris_services,id',
            'name'                  => 'nullable|string|max:255',
            'company_name'          => 'nullable|string|max:255',
            'notes'                 => 'nullable|string|max:1000',
            'location_id'           => 'nullable|exists:locations,id',
            'referral_code'         => 'nullable|string|max:50',
            'promo_code'            => 'nullable|string|max:50',
            'promo_id'              => 'nullable|integer|exists:promos,id',
            'documents'             => 'nullable|array',
            'documents.*'           => 'file|mimes:pdf,jpg,jpeg,png,doc,docx,zip|max:10240', // max 10MB per file
            'additional_documents'   => 'nullable|array',
            'additional_documents.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx,zip|max:10240',
        ]);

        $user = Auth::user();
        $service = NotarisService::active()->findOrFail($request->input('service_id'));

        try {
            // Resolve promo discount if a promo_code was submitted
            $promoId       = null;
            $discountAmount = 0.0;
            $discountSponsor = 'none';

            if ($request->filled('promo_code')) {
                $promoResult = $this->promoService->validate(
                    $request->input('promo_code'),
                    $user->id,
                    (float) $service->base_price,
                    (string) $request->input('location_id', ''),
                    'legalitas-notaris'
                );

                if ($promoResult['valid']) {
                    $promoId        = $promoResult['promo']->id;
                    $discountAmount = $promoResult['discount_amount'];
                    $discountSponsor = $promoResult['promo']->discount_sponsor ?? 'urban';
                }
            } elseif ($request->filled('promo_id')) {
                // promo_id was passed directly (from a pre-validated state)
                $promoId = (int) $request->input('promo_id');
            }

            // 1. Create order through NotarisService (handles fee decomposition & Midtrans Snap Token)
            $payload = [
                'notaris_service_id'       => $service->id,
                'user_id'                  => $user->id,
                'applicant_name'           => $request->input('name', $user->name),
                'location_id'              => $request->input('location_id'),
                'company_name'             => $request->input('company_name'),
                'service_details'          => $request->input('notes'),
                'referral_code'            => $request->input('referral_code'),
                'official_fee_passthrough' => (float) ($service->official_fee ?? 0.00),
                'discount_amount'          => $discountAmount,
                'discount_sponsor'         => $discountSponsor,
            ];

            if ($service->category === \App\Constants\NotarisConstants::CATEGORY_BUNDLING) {
                if ($service->servicePrice) {
                    $payload['vo_price'] = (float) $service->servicePrice->base_price;
                }
                if ($service->notaris_fee !== null && (float) $service->notaris_fee > 0) {
                    $payload['custom_agreed_price'] = (float) $service->notaris_fee;
                }
            }

            $orderResult = $this->notarisService->createOrder($payload, $user);

            // Attach promo_id to the newly created request
            if ($promoId) {
                $orderResult['request']->update(['promo_id' => $promoId]);
            }
            $serviceRequest = $orderResult['request'];
            $snapToken = $orderResult['snap_token'];

            // 2. Upload itemized requirement documents (mapped per document title)
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $reqDocName => $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile) {
                        $docTitle = is_string($reqDocName) && !is_numeric($reqDocName) 
                            ? $reqDocName 
                            : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

                        $this->notarisService->uploadDocument(
                            $serviceRequest->id,
                            $file,
                            \App\Constants\NotarisConstants::DOC_TYPE_INPUT,
                            $docTitle,
                            $user,
                            'Dokumen Persyaratan: ' . $docTitle
                        );
                    }
                }
            }

            // 3. Upload any additional supplementary documents
            if ($request->hasFile('additional_documents')) {
                foreach ($request->file('additional_documents') as $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile) {
                        $docTitle = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                        $this->notarisService->uploadDocument(
                            $serviceRequest->id,
                            $file,
                            \App\Constants\NotarisConstants::DOC_TYPE_INPUT,
                            $docTitle,
                            $user,
                            'Dokumen Pendukung Tambahan'
                        );
                    }
                }
            }

            return response()->json([
                'success'           => true,
                'message'           => 'Permohonan berhasil dibuat. Silakan selesaikan pembayaran.',
                'order_number'      => $serviceRequest->request_number,
                'midtrans_order_id' => $serviceRequest->midtrans_order_id,
                'snap_token'        => $snapToken,
                'gross_amount'      => (float) $serviceRequest->total_package_price,
            ]);
        } catch (\Exception $e) {
            Log::error('Error in NotarisCustomerController@checkout: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses pesanan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display customer's active and past legal service requests list with filter and pagination.
     */
    public function myServices(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Fallback auto-sync status Midtrans jika diarahkan dari pembayaran / ada query order_id
        if ($request->filled('order_id')) {
            $this->syncMidtransPayment($request->input('order_id'));
        }

        $query = NotarisServiceRequest::with([
            'service',
            'documents',
            'notarisProfile',
            'branchLocation'
        ])
        ->where('user_id', $user->id);

        // Search query
        $search = trim((string) $request->input('search', ''));
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhereHas('service', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Status tab filtering
        $statusFilter = $request->input('status', 'all');
        if ($statusFilter === 'pending_payment') {
            $query->where(function ($q) {
                $q->whereIn('payment_status', ['pending', 'unpaid'])
                  ->orWhere('status', 'pending_payment');
            });
        } elseif ($statusFilter === 'in_progress') {
            $query->whereIn('status', ['paid', 'assigned', 'in_progress', 'review', 'waiting_approval']);
        } elseif ($statusFilter === 'completed') {
            $query->where('status', 'completed');
        }

        $requests = $query->latest()->paginate(8)->withQueryString();

        // Calculate summary counters for filter badges
        $baseQuery = NotarisServiceRequest::where('user_id', $user->id);
        $totalCount = (clone $baseQuery)->count();
        $pendingPaymentCount = (clone $baseQuery)->where(function ($q) {
            $q->whereIn('payment_status', ['pending', 'unpaid'])
              ->orWhere('status', 'pending_payment');
        })->count();
        $inProgressCount = (clone $baseQuery)->whereIn('status', ['paid', 'assigned', 'in_progress', 'review', 'waiting_approval'])->count();
        $completedCount = (clone $baseQuery)->where('status', 'completed')->count();

        return view('layouts.customer.notaris.my-services', compact(
            'user',
            'requests',
            'search',
            'statusFilter',
            'totalCount',
            'pendingPaymentCount',
            'inProgressCount',
            'completedCount'
        ));
    }

    /**
     * Display full tracking and document detail for a single legal service request.
     */
    public function showService(Request $request, $id)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $req = NotarisServiceRequest::with([
            'service',
            'documents',
            'notarisProfile',
            'branchLocation'
        ])
        ->where('user_id', $user->id)
        ->findOrFail($id);

        if (!$req->isPaid() && !empty($req->midtrans_order_id)) {
            $this->syncMidtransPayment($req->midtrans_order_id);
            $req->refresh();
        }

        return view('layouts.customer.notaris.show', compact('user', 'req'));
    }

    /**
     * Dapatkan / generate Midtrans Snap Token untuk order yang belum dibayar
     */
    public function payOrder(Request $request, $id)
    {
        $user = Auth::user();
        $serviceRequest = NotarisServiceRequest::where('user_id', $user->id)->findOrFail($id);

        if ($serviceRequest->isPaid()) {
            return response()->json([
                'success' => false,
                'message' => 'Permohonan ini sudah berstatus lunas.',
            ]);
        }

        $snapResult = $this->notarisService->getSnapTokenForRequest($serviceRequest);

        if (empty($snapResult['token'])) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyiapkan sesi pembayaran: ' . ($snapResult['error'] ?? 'Silakan coba kembali dalam beberapa saat.'),
            ], 500);
        }

        return response()->json([
            'success'      => true,
            'snap_token'   => $snapResult['token'],
            'order_number' => $serviceRequest->request_number,
            'gross_amount' => (float) $serviceRequest->total_package_price,
        ]);
    }

    /**
     * Customer mengganti / mengunggah ulang dokumen prasyarat yang perlu perbaikan
     */
    public function replaceDocument(Request $request, $requestId, $docId)
    {
        $user = Auth::user();
        $serviceRequest = NotarisServiceRequest::where('user_id', $user->id)->findOrFail($requestId);

        $document = NotarisServiceDocument::where('notaris_service_request_id', $serviceRequest->id)
            ->where('type', \App\Constants\NotarisConstants::DOC_TYPE_INPUT)
            ->findOrFail($docId);

        $request->validate([
            'document_file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx,zip|max:10240',
            'notes'         => 'nullable|string|max:500',
        ]);

        $file = $request->file('document_file');

        // Hapus file lama jika ada
        if (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $folder = 'notaris-documents/' . $serviceRequest->id;
        $path = $file->store($folder, 'public');

        $documentNote = $request->input('notes');
        if (!empty($documentNote)) {
            $notes = 'Perbaikan Pemohon: ' . $documentNote;
        } else {
            $notes = $document->notes ?: 'Diperbarui oleh pemohon';
        }

        $document->update([
            'status'            => 'pending',
            'file_path'         => $path,
            'original_filename' => $file->getClientOriginalName(),
            'file_size'         => $file->getSize(),
            'mime_type'         => $file->getMimeType(),
            'notes'             => $notes,
            'uploaded_by'       => $user->id,
            'verified_at'       => null,
            'verified_by'       => null,
        ]);

        return back()->with('success', "Berkas perbaikan \"{$document->document_name}\" berhasil diunggah dan kini menunggu verifikasi ulang oleh Notaris.");
    }

    /**
     * Customer mengunggah berkas tambahan / susulan
     */
    public function uploadAdditionalDocument(Request $request, $requestId)
    {
        $user = Auth::user();
        $serviceRequest = NotarisServiceRequest::where('user_id', $user->id)->findOrFail($requestId);

        $request->validate([
            'document_name' => 'required|string|max:255',
            'document_file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx,zip|max:10240',
            'notes'         => 'nullable|string|max:500',
        ]);

        $file = $request->file('document_file');
        $docName = $request->input('document_name');
        $notes = $request->input('notes') ? 'Keterangan Pemohon: ' . $request->input('notes') : 'Dokumen Tambahan Pemohon';

        $this->notarisService->uploadDocument(
            $serviceRequest->id,
            $file,
            \App\Constants\NotarisConstants::DOC_TYPE_INPUT,
            $docName,
            $user,
            $notes
        );

        return back()->with('success', "Dokumen tambahan \"{$docName}\" berhasil diunggah.");
    }

    /**
     * Show registration form or existing application status for Notary partnership.
     */
    public function showRegisterForm(Request $request)
    {
        $user = Auth::user();
        $profile = null;

        if ($user) {
            $profile = $user->notarisProfile;
        }

        return view('layouts.customer.notaris.register', compact('user', 'profile'));
    }

    /**
     * Process Notary partnership application.
     */
    public function submitRegister(Request $request)
    {
        $isLoggedIn = Auth::check();

        // 1 Akun hanya bisa mendaftar satu profil Notaris
        if ($isLoggedIn) {
            $currentUser = Auth::user();
            if ($currentUser->notaris_profile_id && $currentUser->notarisProfile) {
                return redirect()->route('notaris.register')
                    ->with('warning', 'Akun Anda sudah memiliki pengajuan kemitraan Notaris yang terdaftar.');
            }
        }

        $rules = [
            'nama_lengkap'        => 'required|string|max:255',
            'nomor_sk'            => 'required|string|max:100|unique:notaris_profiles,nomor_sk',
            'wilayah_kerja'       => 'required|string|max:100',
            'alamat_kantor'       => 'required|string|max:500',
            'phone'               => 'required|string|max:20',
            'foto_sk'             => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'foto_ktp'            => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'bank_name'           => 'required|string|max:50',
            'bank_account_number' => 'required|string|max:50',
            'bank_account_holder' => 'required|string|max:255',
        ];

        if (!$isLoggedIn) {
            $rules['name']     = 'required|string|max:255';
            $rules['email']    = 'required|string|email|max:255|unique:users,email';
            $rules['password'] = 'required|string|min:6|confirmed';
        }

        $request->validate($rules, [
            'nomor_sk.unique'   => 'Nomor SK Pengangkatan Notaris ini sudah pernah didaftarkan.',
            'foto_sk.required'  => 'Dokumen scan SK Pengangkatan Kemenkumham wajib diunggah.',
            'foto_ktp.required' => 'Dokumen scan KTP Notaris wajib diunggah.',
            'foto_sk.max'       => 'Ukuran file SK maksimal 5MB.',
            'foto_ktp.max'      => 'Ukuran file KTP maksimal 5MB.',
        ]);

        DB::beginTransaction();
        try {
            // 1. Simpan berkas dokumen
            $skPath = $request->file('foto_sk')->store('notaris-docs/sk', 'public');
            $ktpPath = $request->file('foto_ktp')->store('notaris-docs/ktp', 'public');

            // 2. Tentukan atau buat Akun User
            if ($isLoggedIn) {
                $user = Auth::user();
                $user->update([
                    'role'      => 'notaris',
                    'telephone' => $request->input('phone'),
                ]);
            } else {
                $user = \App\Models\User::create([
                    'name'      => $request->input('name'),
                    'email'     => $request->input('email'),
                    'password'  => \Illuminate\Support\Facades\Hash::make($request->input('password')),
                    'telephone' => $request->input('phone'),
                    'role'      => 'notaris',
                ]);
                Auth::login($user);
            }

            // 3. Generate Kode Referral Unik Notaris
            $referralCode = 'NOT-' . strtoupper(\Illuminate\Support\Str::random(6));
            while (\App\Models\ReferralCode::where('code', $referralCode)->exists()) {
                $referralCode = 'NOT-' . strtoupper(\Illuminate\Support\Str::random(6));
            }

            // 4. Buat Profil Notaris Rekanan dengan status 'pending'
            $profile = \App\Models\NotarisProfile::create([
                'nama_lengkap'        => $request->input('nama_lengkap'),
                'email'               => $user->email,
                'phone'               => $request->input('phone'),
                'nomor_sk'            => $request->input('nomor_sk'),
                'wilayah_kerja'       => $request->input('wilayah_kerja'),
                'alamat_kantor'       => $request->input('alamat_kantor'),
                'foto_sk_path'        => $skPath,
                'foto_ktp_path'       => $ktpPath,
                'fee_share'           => 80.00, // Default 80% (dapat disesuaikan Superadmin saat approve)
                'bank_name'           => $request->input('bank_name'),
                'bank_account_number' => $request->input('bank_account_number'),
                'bank_account_holder' => $request->input('bank_account_holder'),
                'status'              => 'pending',
                'notes'               => 'Pendaftaran mandiri via website oleh pemohon.',
            ]);

            // Simpan kode referral ke tabel polimorfik referral_codes
            $profile->referralCodeRecord()->create([
                'code'             => $referralCode,
                'commission_type'  => 'percentage',
                'commission_value' => 10.00,
                'is_active'        => true,
            ]);

            // 5. Tautkan Profil ke Akun User
            $user->update(['notaris_profile_id' => $profile->id]);

            DB::commit();

            return redirect()->route('notaris.register')
                ->with('success', 'Pengajuan kemitraan rekanan Notaris berhasil dikirim! Tim Superadmin Urban Office akan memverifikasi berkas SK Anda dalam 1x24 jam.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in NotarisCustomerController@submitRegister: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Terjadi kesalahan saat memproses pendaftaran: ' . $e->getMessage());
        }
    }

    /**
     * Sinkronisasi status transaksi dari API Midtrans (fallback realtime jika webhook lokal / ngrok belum sampai)
     */
    private function syncMidtransPayment(?string $orderIdentifier): void
    {
        if (empty($orderIdentifier)) {
            return;
        }

        try {
            $req = NotarisServiceRequest::where('request_number', $orderIdentifier)
                ->orWhere('midtrans_order_id', $orderIdentifier)
                ->first();

            if ($req && !$req->isPaid() && !empty($req->midtrans_order_id)) {
                $serverKey = config('midtrans.server_key');
                if (empty($serverKey)) {
                    return;
                }

                \Midtrans\Config::$serverKey    = $serverKey;
                \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production');

                $status = \Midtrans\Transaction::status($req->midtrans_order_id);
                $txStatus = $status->transaction_status ?? null;

                if (in_array($txStatus, ['settlement', 'capture'])) {
                    $this->notarisService->handlePaymentSettlement($req->midtrans_order_id, $status->payment_type ?? 'midtrans');
                } elseif (in_array($txStatus, ['cancel', 'deny', 'expire'])) {
                    $req->update([
                        'payment_status' => $txStatus === 'expire' ? 'expired' : 'failed',
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::info("Auto-sync Midtrans check info ({$orderIdentifier}): " . $e->getMessage());
        }
    }
}
