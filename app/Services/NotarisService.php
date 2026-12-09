<?php

namespace App\Services;

use App\Constants\NotarisConstants;
use App\Models\NotarisPayout;
use App\Models\NotarisProfile;
use App\Models\NotarisService as NotarisServiceModel;
use App\Models\NotarisServiceDocument;
use App\Models\NotarisServiceRequest;
use App\Models\ServicePrice;
use App\Models\Mitra;
use App\Models\User;
use App\Models\ReferralCode;
use App\Models\Transaction;
use App\Models\Contract;
use App\Models\Location;
use App\Models\ServiceCategory;
use App\Events\TransactionSettled;
use App\Repositories\Contracts\NotarisRepositoryInterface;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class NotarisService
{
    public function __construct(
        protected NotarisRepositoryInterface $notarisRepo
    ) {}

    // ==========================================================
    // 1. DEKOMPOSISI HARGA & LOGIKA FINANSIAL (CASE 1 S.D. CASE 8)
    // ==========================================================

    /**
     * Hitung rincian dekomposisi nilai transaksi secara presisi
     *
     * @param NotarisServiceModel $service
     * @param array $options [
     *    'notaris_profile_id' => ?int,
     *    'vo_price' => ?float,
     *    'custom_agreed_price' => ?float,
     *    'official_fee_passthrough' => ?float,
     *    'referral_code' => ?string,
     *    'discount_amount' => ?float,
     *    'discount_sponsor' => ?string ('urban'|'notaris'|'none')
     * ]
     * @return array
     */
    public function calculateFeeDecomposition(NotarisServiceModel $service, array $options = []): array
    {
        $isBundling = ($service->category === NotarisConstants::CATEGORY_BUNDLING);
        $totalBasePrice = (float) $service->base_price;

        if ($isBundling) {
            // 1. Komponen Sewa VO (Virtual Office)
            if (isset($options['vo_price']) && (float) $options['vo_price'] > 0) {
                $voPrice = (float) $options['vo_price'];
            } elseif ($service->servicePrice) {
                $voPrice = (float) $service->servicePrice->base_price;
            } elseif (!empty($service->service_price_id)) {
                $sp = ServicePrice::find($service->service_price_id);
                $voPrice = $sp ? (float) $sp->base_price : 0.00;
            } elseif ($service->notaris_fee !== null && (float) $service->notaris_fee > 0) {
                $voPrice = max(0.00, $totalBasePrice - (float) $service->notaris_fee);
            } else {
                // Fallback untuk bundling legacy tanpa ServicePrice
                $voPrice = $totalBasePrice > 3500000.00 ? 3500000.00 : round($totalBasePrice * 0.5, 2);
            }

            // Pastikan voPrice tidak melebihi totalBasePrice jika tidak ada custom agreed price
            if ($voPrice > $totalBasePrice && !isset($options['custom_agreed_price'])) {
                $voPrice = $totalBasePrice;
            }

            // 2. Komponen Jasa Legalitas Kotor
            if (isset($options['custom_agreed_price']) && (float) $options['custom_agreed_price'] > 0) {
                $agreedPrice = (float) $options['custom_agreed_price'];
            } elseif ($service->notaris_fee !== null && (float) $service->notaris_fee > 0) {
                $agreedPrice = (float) $service->notaris_fee;
            } else {
                $agreedPrice = max(0.00, $totalBasePrice - $voPrice);
            }
        } else {
            // Layanan Standalone (Murni Jasa Legalitas)
            $voPrice = 0.00;
            $agreedPrice = isset($options['custom_agreed_price']) && (float) $options['custom_agreed_price'] > 0
                ? (float) $options['custom_agreed_price']
                : $totalBasePrice;
        }

        // 3. Biaya Resmi Passthrough (PNBP / LPH Halal / BPOM Lab - non komisi)
        $officialPassthrough = isset($options['official_fee_passthrough'])
            ? (float) $options['official_fee_passthrough']
            : (float) ($service->official_fee ?? 0.00);

        // 4. Jasa Bersih yang Menjadi Objek Bagi Hasil
        $netServicePrice = max(0.00, $agreedPrice - $officialPassthrough);

        // 5. Persentase Komisi Notaris (Default dari profil jika ada, atau 80%)
        $notarisProfile = null;
        if (!empty($options['notaris_profile_id'])) {
            $notarisProfile = $this->notarisRepo->getProfileById((int) $options['notaris_profile_id']);
        }
        $feePercentage = $notarisProfile ? (float) $notarisProfile->fee_share : 80.00;

        // 6. Penanganan Diskon / Promo (Tipe A: Ditanggung Urban vs Tipe B: Ditanggung Notaris)
        $discountAmount = (float) ($options['discount_amount'] ?? 0.00);
        $discountSponsor = $options['discount_sponsor'] ?? NotarisConstants::SPONSOR_NONE;

        if ($discountAmount > 0 && $discountSponsor === NotarisConstants::SPONSOR_NOTARIS) {
            // Tipe B: Diskon ditanggung Notaris (Fee notaris berkurang sebesar diskon)
            $rawNotarisShare = ($feePercentage / 100) * $netServicePrice;
            $notarisFee = max(0.00, $rawNotarisShare - $discountAmount);
            $urbanFee = $netServicePrice - $rawNotarisShare; // Margin Urban tetap utuh
        } elseif ($discountAmount > 0 && $discountSponsor === NotarisConstants::SPONSOR_URBAN) {
            // Tipe A: Diskon ditanggung Urban (Fee notaris tetap utuh, margin Urban yang terpotong)
            $notarisFee = ($feePercentage / 100) * $netServicePrice;
            $rawUrbanShare = $netServicePrice - $notarisFee;
            $urbanFee = max(0.00, $rawUrbanShare - $discountAmount);
        } else {
            // Tanpa diskon
            $notarisFee = ($feePercentage / 100) * $netServicePrice;
            $urbanFee = $netServicePrice - $notarisFee;
        }

        // Passthrough kembali ditambahkan ke hak bayar instansi/notaris
        $totalNotarisReceivable = $notarisFee + $officialPassthrough;

        // 7. Tracking Referral (Mitra vs Notaris)
        $referralCode = $options['referral_code'] ?? null;
        $referralType = NotarisConstants::REFERRAL_NONE;
        $referralUserId = null;
        $referralFeeAmount = 0.00;

        if (!empty($referralCode)) {
            // Cari kode referral di tabel terpusat referral_codes
            $referral = ReferralCode::with('referrer')->where('code', $referralCode)->active()->first();

            if ($referral && $referral->isAvailable()) {
                $referrer = $referral->referrer;

                if ($referrer instanceof NotarisProfile) {
                    $referralType = NotarisConstants::REFERRAL_NOTARIS;
                    $referralUserId = $referrer->user?->id;
                    // Case 5: Notaris bawa klien bundling sewa VO -> dapat bonus sewa VO tahun pertama
                    if ($isBundling && $voPrice > 0) {
                        $referralPct = (float) ($referral->commission_value ?? 10.00) / 100;
                        $referralFeeAmount = $referralPct * $voPrice;
                    }
                } elseif ($referrer instanceof Mitra) {
                    // Cek apakah transaksi bundling dan lokasi yang dipilih adalah cabang milik Mitra ini sendiri
                    $selectedLocationId = (int) ($options['location_id'] ?? 0);
                    $mitraLocationIds = $referrer->locations->pluck('id')->toArray();
                    $isSelfBranch = $isBundling && in_array($selectedLocationId, $mitraLocationIds, true);

                    if ($isSelfBranch) {
                        // 🛡️ ATURAN ANTI DOUBLE-DIPPING:
                        // Mitra sudah memperoleh bagi hasil dari komponen sewa VO di gedungnya sendiri.
                        // Tidak diperkenankan klaim ganda komisi referral untuk transaksi di lokasi miliknya sendiri.
                        $referralType = NotarisConstants::REFERRAL_NONE;
                        $referralFeeAmount = 0.00;
                        $referralUserId = null;
                        Log::info("🛡️ [Anti-DoubleDipping] Kode referral '{$referralCode}' (Mitra #{$referrer->id}) diabaikan karena customer memilih cabang milik mitra sendiri (Location ID: {$selectedLocationId}). Mitra tetap memperoleh bagi hasil sewa gedung VO.");
                    } else {
                        $referralType = NotarisConstants::REFERRAL_MITRA;
                        $commissionPct = (float) ($referral->commission_value ?? 5.00) / 100;
                        $referralFeeAmount = $commissionPct * $netServicePrice;

                        // User ID penerima komisi referral
                        $mitraUser = $referrer->user ?? User::where('mitra_id', $referrer->id)->first();
                        if ($mitraUser) {
                            $referralUserId = $mitraUser->id;
                        }

                        // Kurangi margin Urban sebesar referral fee mitra
                        $urbanFee = max(0.00, $urbanFee - $referralFeeAmount);
                    }
                }
            }
        }

        // Total Yang Harus Dibayar Customer di Website
        $totalCustomerPay = ($voPrice + $agreedPrice) - $discountAmount;

        return [
            'total_package_price'      => round($totalCustomerPay, 2),
            'vo_component_price'       => round($voPrice, 2),
            'agreed_price'             => round($agreedPrice, 2),
            'official_fee_passthrough' => round($officialPassthrough, 2),
            'net_service_price'        => round($netServicePrice, 2),
            'notaris_fee_percentage'   => round($feePercentage, 2),
            'notaris_fee'              => round($totalNotarisReceivable, 2),
            'urban_fee'                => round($urbanFee, 2),
            'referral_code'            => $referralCode,
            'referral_type'            => $referralType,
            'referral_user_id'         => $referralUserId,
            'referral_fee_amount'      => round($referralFeeAmount, 2),
            'discount_amount'          => round($discountAmount, 2),
            'discount_sponsor'         => $discountSponsor,
        ];
    }

    // ==========================================================
    // 2. PEMBUATAN ORDER & INTEGRASI CHECKOUT MIDTRANS
    // ==========================================================

    /**
     * Buat Permintaan Layanan Notaris Baru & Generate Snap Token Midtrans
     *
     * @param array $payload
     * @param User|null $customer
     * @return array ['request' => NotarisServiceRequest, 'snap_token' => string, 'redirect_url' => ?string]
     */
    public function createOrder(array $payload, ?User $customer = null): array
    {
        $service = $this->notarisRepo->getServiceById((int) $payload['notaris_service_id']);
        if (!$service) {
            throw new Exception('Layanan yang dipilih tidak valid atau sudah tidak aktif.');
        }

        // Kalkulasi pembagian hasil otomatis
        $decomp = $this->calculateFeeDecomposition($service, $payload);

        return DB::transaction(function () use ($payload, $customer, $service, $decomp) {
            $requestNumber = NotarisServiceRequest::generateRequestNumber();
            $midtransOrderId = $requestNumber;

            $requestData = array_merge($decomp, [
                'request_number'     => $requestNumber,
                'user_id'            => $customer?->id ?? $payload['user_id'] ?? null,
                'applicant_name'     => $payload['applicant_name'] ?? $customer?->name,
                'contract_id'        => $payload['contract_id'] ?? null,
                'notaris_profile_id' => $payload['notaris_profile_id'] ?? null,
                'notaris_service_id' => $service->id,
                'location_id'        => $payload['location_id'] ?? $customer?->location_id ?? null,
                'company_name'       => $payload['company_name'] ?? null,
                'service_details'    => $payload['service_details'] ?? null,
                'midtrans_order_id'  => $midtransOrderId,
                'payment_status'     => NotarisConstants::PAYMENT_UNPAID,
                'status'             => NotarisConstants::STATUS_PENDING,
            ]);

            $notarisRequest = $this->notarisRepo->createRequest($requestData);
            $notarisRequest->setRelation('service', $service);

            // Simpan dokumen persyaratan jika ada yang diupload saat pemesanan
            if (!empty($payload['documents']) && is_array($payload['documents'])) {
                foreach ($payload['documents'] as $docName => $file) {
                    if ($file instanceof UploadedFile) {
                        $this->uploadDocument(
                            $notarisRequest->id,
                            $file,
                            NotarisConstants::DOC_TYPE_INPUT,
                            (string) $docName,
                            $customer
                        );
                    }
                }
            }

            // Generate Midtrans Snap Token
            $snapResult = $this->generateMidtransSnapToken($notarisRequest, $customer);

            // Simpan snap_token, redirect_url, dan expired_at ke database
            if (!empty($snapResult['token'])) {
                $notarisRequest->update([
                    'snap_token'   => $snapResult['token'],
                    'redirect_url' => $snapResult['redirect_url'] ?? null,
                    'expired_at'   => now()->addHours((int) config('midtrans.snap_expiry_hours', 24)),
                ]);
            }

            Log::info("✅ [NotarisService] Order created: {$notarisRequest->request_number}, Midtrans ID: {$midtransOrderId}");

            return [
                'request'      => $notarisRequest,
                'snap_token'   => $snapResult['token'] ?? null,
                'redirect_url' => $snapResult['redirect_url'] ?? null,
            ];
        });
    }

    /**
     * Alias method for creating a service request (compatibility wrapper)
     *
     * @param int|null $userId
     * @param int $serviceId
     * @param array $data
     * @return NotarisServiceRequest
     */
    public function createServiceRequest(?int $userId, int $serviceId, array $data = []): NotarisServiceRequest
    {
        $payload = array_merge($data, [
            'user_id'            => $userId,
            'notaris_service_id' => $serviceId,
            'location_id'        => $data['mitra_location_id'] ?? $data['location_id'] ?? null,
            'company_name'       => $data['company_name'] ?? null,
            'service_details'    => $data['notes'] ?? $data['service_details'] ?? null,
            'referral_code'      => $data['referral_code'] ?? null,
        ]);
        $customer = $userId ? User::find($userId) : null;
        $result = $this->createOrder($payload, $customer);
        return $result['request'];
    }

    /**
     * Dapatkan Snap Token untuk permohonan yang belum terbayar
     */
    public function getSnapTokenForRequest(NotarisServiceRequest $request): array
    {
        // Tetap gunakan order ID asli / lama (tidak membuat ID acak baru saat klik Bayar)
        if (empty($request->midtrans_order_id)) {
            $request->update([
                'midtrans_order_id' => $request->request_number,
            ]);
            $request->refresh();
        }

        // REUSE snap token jika sudah pernah digenerate dan belum expired (agar countdown Midtrans tidak reset)
        if (!empty($request->snap_token) && $request->expired_at && now()->lt($request->expired_at)) {
            Log::info("♻️ [NotarisService] Reusing existing snap_token for {$request->request_number}, expires at: {$request->expired_at}");
            return [
                'token'        => $request->snap_token,
                'redirect_url' => $request->redirect_url,
                'reused'       => true,
            ];
        }

        // Jika belum ada atau sudah expired, generate snap token baru
        $snapResult = $this->generateMidtransSnapToken($request->fresh(), $request->user);

        if (!empty($snapResult['token'])) {
            $request->update([
                'snap_token'   => $snapResult['token'],
                'redirect_url' => $snapResult['redirect_url'] ?? null,
                'expired_at'   => now()->addHours((int) config('midtrans.snap_expiry_hours', 24)),
            ]);
        }

        return $snapResult;
    }

    /**
     * Konfigurasi & request Snap Token ke Midtrans
     */
    public function generateMidtransSnapToken(NotarisServiceRequest $request, ?User $customer): array
    {
        $serverKey = config('midtrans.server_key') ?: config('services.midtrans.server_key');
        if (empty($serverKey)) {
            Log::warning('⚠️ Midtrans Server Key belum diatur di config/midtrans.php atau .env');
            return ['token' => 'SIMULATED_TOKEN_' . ($request->midtrans_order_id ?: $request->request_number), 'redirect_url' => null];
        }

        $isProduction = config('midtrans.is_production') ?? config('services.midtrans.is_production', false);

        \Midtrans\Config::$serverKey    = $serverKey;
        \Midtrans\Config::$isProduction = (bool) $isProduction;
        \Midtrans\Config::$isSanitized  = true;
        \Midtrans\Config::$is3ds        = true;

        $grossAmount = max(1, (int) round($request->total_package_price));
        $serviceCode = $request->service?->code ?? ('SRV-' . $request->notaris_service_id);
        $serviceName = $request->service?->name ?? 'Layanan Legalitas & Notaris';
        $orderId = $request->midtrans_order_id ?: $request->request_number;

        $params = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $customer?->name ?? 'Customer Legalitas',
                'email'      => $customer?->email ?? 'guest@urbanoffice.co.id',
                'phone'      => $customer?->telephone ?? ($customer?->phone ?? '08123456789'),
            ],
            'item_details' => [
                [
                    'id'       => (string) $serviceCode,
                    'price'    => $grossAmount,
                    'quantity' => 1,
                    'name'     => substr($serviceName, 0, 50),
                ]
            ],
        ];

        try {
            $snapTx = \Midtrans\Snap::createTransaction($params);

            return [
                'token'        => $snapTx->token ?? null,
                'redirect_url' => $snapTx->redirect_url ?? null,
            ];
        } catch (Exception $e) {
            Log::error('❌ [NotarisService] Gagal generate Midtrans Snap: ' . $e->getMessage());

            // Hanya jika error disebabkan order_id sudah pernah sukses/selesai di Midtrans, fallback dengan suffix
            if (str_contains(strtolower($e->getMessage()), 'order_id') || str_contains(strtolower($e->getMessage()), 'sudah digunakan') || str_contains(strtolower($e->getMessage()), 'already been taken') || str_contains(strtolower($e->getMessage()), 'already processed')) {
                $retryOrderId = ($request->request_number ?: $orderId) . '-R' . time();
                $request->update(['midtrans_order_id' => $retryOrderId]);
                $params['transaction_details']['order_id'] = $retryOrderId;

                try {
                    $retryTx = \Midtrans\Snap::createTransaction($params);
                    return [
                        'token'        => $retryTx->token ?? null,
                        'redirect_url' => $retryTx->redirect_url ?? null,
                    ];
                } catch (Exception $retryEx) {
                    Log::error('❌ [NotarisService] Retry Snap juga gagal: ' . $retryEx->getMessage());
                    return ['token' => null, 'redirect_url' => null, 'error' => $retryEx->getMessage()];
                }
            }

            return ['token' => null, 'redirect_url' => null, 'error' => $e->getMessage()];
        }
    }

    // ==========================================================
    // 3. PENANGANAN WEBHOOK SETTLEMENT
    // ==========================================================

    /**
     * Handle webhook settlement otomatis dari Midtrans
     */
    public function handlePaymentSettlement(string $midtransOrderId, ?string $paymentType = null): ?NotarisServiceRequest
    {
        $request = $this->notarisRepo->getRequestByMidtransOrderId($midtransOrderId);
        if (!$request) {
            Log::warning("⚠️ [NotarisService] Order not found for Midtrans ID: {$midtransOrderId}");
            return null;
        }

        if ($request->isPaid()) {
            return $request; // Idempotent check
        }

        DB::transaction(function () use ($request, $paymentType) {
            $this->notarisRepo->updateRequest($request, [
                'payment_status' => NotarisConstants::PAYMENT_PAID,
                'status'         => NotarisConstants::STATUS_PAID,
                'payment_type'   => $paymentType,
                'paid_at'        => now(),
            ]);

            Log::info("💰 [NotarisService] Payment settled for: {$request->request_number}");

            // 🏢 OTOMASI BUNDLING VO:
            // Jika permohonan merupakan paket Bundling dan belum memiliki kontrak VO, buatkan transaksi & kontrak VO otomatis
            if ($request->isBundling() && empty($request->contract_id)) {
                $this->createVirtualOfficeBookingForBundling($request, $paymentType);
            }

            // ⚖️ PENCATATAN TRANSAKSI RESMI LEGALITAS:
            // Catat transaksi pendapatan jasa legalitas ke tabel transactions agar tampil di Finance & Superadmin
            $this->recordLegalitasTransaction($request, $paymentType);
        });

        return $request->fresh();
    }

    /**
     * Otomatis membuat Transaksi VO, Invoice VO, dan Kontrak VO untuk pesanan Bundling
     */
    public function createVirtualOfficeBookingForBundling(NotarisServiceRequest $request, ?string $paymentType = null): ?Contract
    {
        if (!$request->isBundling()) {
            return null;
        }

        // Cek jika kontrak sudah pernah dibuat
        if ($request->contract_id && $request->contract) {
            return $request->contract;
        }

        $customer = $request->user;
        $location = $request->location ?? ($request->location_id ? Location::find($request->location_id) : null);
        $voAmount = (int) round($request->vo_component_price);

        if (!$location) {
            Log::warning("⚠️ [NotarisService] Bundling request #{$request->request_number} tidak memiliki location_id valid untuk membuat VO booking.");
            return null;
        }

        // Data identitas:
        // nama_lengkap = nama pemohon (orang/PIC)
        // company_name = nama perusahaan yang didirikan
        $personName = $customer?->name ?? 'Pelanggan';
        $companyName = !empty($request->company_name) ? trim($request->company_name) : null;
        $orderId = 'VO-' . $request->request_number;

        // Cari service_category_id untuk Virtual Office (default 10)
        $serviceCategoryId = ServiceCategory::where('name', 'Virtual Office')->value('id') ?? 10;

        // Buat atau cari transaksi Virtual Office
        $transaction = Transaction::where('order_id', $orderId)->first();

        if (!$transaction) {
            $transaction = Transaction::create([
                'user_id'             => $customer?->id,
                'location_id'         => $location->id,
                'city_id'             => $location->city_id,
                'mitra_id'            => $location->mitra_id,
                'room_type'           => 'Virtual Office',
                'service_category_id' => $serviceCategoryId,
                'paket'               => 'yearly',
                'tahun'               => 1,
                'bulan'               => 12,
                'jumlah_orang'        => 1,
                'nama_lengkap'        => $personName,
                'email'               => $customer?->email ?? 'customer@urbanoffice.com',
                'phone'               => $customer?->telephone ?? $customer?->phone ?? null,
                'company_name'        => $companyName,
                'order_id'            => $orderId,
                'gross_amount'        => $voAmount,
                'deposit'             => 0,
                'status'              => 'settlement',
                'payment_type'        => $paymentType ?? $request->payment_type ?? 'midtrans',
                'contract_date'       => now()->toDateString(),
                'booking_date'        => now()->toDateString(),
                'transaction_time'    => $request->paid_at ?? now(),
                'notes'               => 'Paket Bundling Legalitas #' . $request->request_number . ' - ' . ($request->service?->name ?? 'VO + Legalitas'),
                'is_read'             => false,
            ]);

            Log::info("🏢 [NotarisService] Virtual Office transaction created for Bundling: {$orderId}", [
                'transaction_id' => $transaction->id,
                'location_id'    => $location->id,
                'mitra_id'       => $location->mitra_id,
                'gross_amount'   => $voAmount,
            ]);
        }

        // Trigger TransactionSettled event agar:
        // 1. TransactionObserver membuat Invoice & bonus VO
        // 2. CreateContractOnSettlement listener membuat Kontrak VO (status = active, nomor kontrak resmi, token QR)
        try {
            $transaction->loadMissing('invoice');
            event(new TransactionSettled($transaction));
            Log::info("✅ [NotarisService] TransactionSettled event dispatched for VO transaction #{$transaction->id}");
        } catch (\Exception $e) {
            Log::error("❌ [NotarisService] Error triggering TransactionSettled for VO transaction #{$transaction->id}: " . $e->getMessage());
        }

        // Ambil Kontrak yang telah dibuat oleh listener
        $contract = Contract::where('transaction_id', $transaction->id)->first();

        // Fallback jika CreateContractOnSettlement listener membutuhkan format tertentu
        if (!$contract) {
            $contract = Contract::create([
                'transaction_id' => $transaction->id,
                'invoice_id'     => optional($transaction->invoice)->id,
                'type'           => 'Virtual Office',
                'status'         => 'active',
                'payment_scheme' => 'full',
                'contract_date'  => now()->toDateString(),
                'start_date'     => now()->toDateString(),
                'end_date'       => now()->addYear()->subDay()->toDateString(),
            ]);
            $sequence = str_pad($contract->id, 3, '0', STR_PAD_LEFT);
            $contract->contract_number = $transaction->order_id . '/VO/' . $sequence
                . '/Urban Office/' . now()->format('m/Y');
            $contract->save();
        }

        // Update link contract_id dan transaction_id di NotarisServiceRequest
        $request->update([
            'transaction_id' => $transaction->id,
            'contract_id'    => $contract->id,
        ]);

        Log::info("🔗 [NotarisService] Request #{$request->request_number} linked to VO Transaction #{$transaction->id} & Contract #{$contract->id}");

        return $contract;
    }

    /**
     * Catat transaksi pendapatan resmi layanan legalitas ke tabel transactions
     * agar terakumulasi di Finance, Superadmin, dan laporan keuangan perusahaan.
     */
    public function recordLegalitasTransaction(NotarisServiceRequest $request, ?string $paymentType = null): ?Transaction
    {
        $customer = $request->user;
        $orderId = 'LEG-' . $request->request_number;
        $legalAmount = (float) ($request->agreed_price > 0 ? $request->agreed_price : $request->total_package_price);

        if ($legalAmount <= 0) {
            return null;
        }

        $transaction = Transaction::where('order_id', $orderId)->first();
        if (!$transaction) {
            $hqLocationId = Location::whereNull('mitra_id')->where('name', 'like', '%Pusat%')->value('id') ?? 5;

            $transaction = Transaction::create([
                'user_id'             => $customer?->id,
                'location_id'         => $hqLocationId, // Layanan legalitas tercatat di Urban Office Pusat (HQ Internal)
                'city_id'             => $request->location?->city_id ?? null,
                'mitra_id'            => null,
                'room_type'           => 'Layanan Legalitas',
                'service_category_id' => null,
                'paket'               => 'Standard',
                'jumlah_orang'        => 1,
                'nama_lengkap'        => $customer?->name ?? 'Pelanggan',
                'email'               => $customer?->email ?? 'customer@urbanoffice.com',
                'phone'               => $customer?->telephone ?? $customer?->phone ?? null,
                'company_name'        => $request->company_name,
                'order_id'            => $orderId,
                'gross_amount'        => $legalAmount,
                'deposit'             => 0,
                'status'              => 'settlement',
                'payment_type'        => $paymentType ?? $request->payment_type ?? 'midtrans',
                'contract_date'       => now()->toDateString(),
                'booking_date'        => $request->paid_at ? \Carbon\Carbon::parse($request->paid_at)->toDateString() : now()->toDateString(),
                'transaction_time'    => $request->paid_at ?? now(),
                'notes'               => 'Layanan Legalitas #' . $request->request_number . ' - ' . ($request->service?->name ?? 'Legalitas'),
                'is_read'             => false,
            ]);

            try {
                event(new TransactionSettled($transaction));
            } catch (\Exception $e) {
                Log::error("❌ [NotarisService] Error triggering TransactionSettled for Legalitas transaction #{$transaction->id}: " . $e->getMessage());
            }

            Log::info("⚖️ [NotarisService] Legalitas transaction recorded: {$orderId} (Rp {$legalAmount})");
        }

        return $transaction;
    }

    // ==========================================================
    // 4. WORKFLOW & PENUGASAN (ASSIGNMENT & PROGRESS)
    // ==========================================================

    /**
     * Tugaskan order lunas ke Notaris Rekanan
     */
    public function assignNotaris(int $requestId, int $notarisProfileId, ?User $adminUser = null): NotarisServiceRequest
    {
        $admin = $adminUser ?? auth()->user();
        $request = $this->notarisRepo->getRequestById($requestId);
        if (!$request) {
            throw new Exception('Permintaan layanan tidak ditemukan.');
        }

        $notaris = $this->notarisRepo->getProfileById($notarisProfileId);
        if (!$notaris || !$notaris->isApproved()) {
            throw new Exception('Notaris yang dipilih belum disetujui atau tidak aktif.');
        }

        $this->notarisRepo->updateRequest($request, [
            'notaris_profile_id' => $notaris->id,
            'status'             => NotarisConstants::STATUS_ASSIGNED,
            'assigned_at'        => now(),
            'assigned_by'        => $admin?->id,
        ]);

        Log::info("📋 [NotarisService] Request #{$request->request_number} assigned to {$notaris->nama_lengkap} by Admin #" . ($admin?->id ?? 'system'));

        return $request->fresh();
    }

    /**
     * Notaris mulai mengerjakan order
     */
    public function startProcessing(int $requestId, User $notarisUser): NotarisServiceRequest
    {
        $request = $this->notarisRepo->getRequestById($requestId);
        if (!$request) {
            throw new Exception('Order tidak ditemukan.');
        }

        // Pastikan hanya notaris yang ditugaskan yang bisa start
        $notarisProfileId = $notarisUser->notarisProfile?->id ?? $notarisUser->id;
        if ($request->notaris_profile_id !== $notarisProfileId) {
            throw new Exception('Anda tidak memiliki otoritas atas order ini.');
        }

        $this->notarisRepo->updateRequest($request, [
            'status'     => NotarisConstants::STATUS_IN_PROGRESS,
            'started_at' => $request->started_at ?? now(),
        ]);

        return $request->fresh();
    }

    /**
     * Upload dokumen persyaratan (input) atau dokumen hasil jadi (output)
     */
    public function uploadDocument(
        int $requestId,
        UploadedFile $file,
        string $type,
        string $docName,
        User|int|null $uploader = null,
        ?string $notes = null
    ): NotarisServiceDocument {
        $folder = 'notaris-documents/' . $requestId;
        $path = $file->store($folder, 'public');

        $uploaderId = $uploader instanceof User ? $uploader->id : $uploader;

        return $this->notarisRepo->storeDocument([
            'notaris_service_request_id' => $requestId,
            'type'                       => $type,
            'document_name'              => $docName,
            'file_path'                  => $path,
            'original_filename'          => $file->getClientOriginalName(),
            'file_size'                  => $file->getSize(),
            'mime_type'                  => $file->getMimeType(),
            'notes'                      => $notes,
            'uploaded_by'                => $uploaderId,
        ]);
    }

    /**
     * Notaris mengajukan verifikasi hasil dokumen
     */
    public function submitForReview(int $requestId, User $notarisUser, ?string $notarisNotes = null): NotarisServiceRequest
    {
        $request = $this->notarisRepo->getRequestById($requestId);
        $notarisProfileId = $notarisUser->notarisProfile?->id ?? $notarisUser->id;
        if (!$request || $request->notaris_profile_id !== $notarisProfileId) {
            throw new Exception('Akses ditolak.');
        }

        $this->notarisRepo->updateRequest($request, [
            'status'        => NotarisConstants::STATUS_REVIEW,
            'notaris_notes' => $notarisNotes,
        ]);

        return $request->fresh();
    }

    /**
     * Admin / Finance / Notaris memverifikasi dokumen output & menyelesaikan order
     */
    public function completeOrder(int $requestId, ?User $verifierUser = null, ?string $adminNotes = null): NotarisServiceRequest
    {
        $request = $this->notarisRepo->getRequestById($requestId);
        if (!$request) {
            throw new Exception('Order tidak ditemukan.');
        }

        $verifier = $verifierUser ?? auth()->user();

        DB::transaction(function () use ($request, $verifier, $adminNotes) {
            $this->notarisRepo->updateRequest($request, [
                'status'       => NotarisConstants::STATUS_COMPLETED,
                'completed_at' => now(),
                'verified_at'  => now(),
                'verified_by'  => $verifier?->id,
                'admin_notes'  => $adminNotes,
            ]);

            // Catat antrean komisi ke tabel notaris_payouts secara otomatis jika belum ada
            if ($request->notaris_profile_id && $request->notaris_fee > 0) {
                $existingPayout = NotarisPayout::where('notaris_service_request_id', $request->id)->exists();
                if (!$existingPayout) {
                    $notaris = $request->notarisProfile ?: NotarisProfile::find($request->notaris_profile_id);
                    $this->notarisRepo->createPayout([
                        'payout_number'              => NotarisPayout::generatePayoutNumber(),
                        'notaris_profile_id'         => $notaris->id,
                        'notaris_service_request_id' => $request->id,
                        'amount'                     => $request->notaris_fee,
                        'status'                     => NotarisConstants::PAYOUT_PENDING,
                        'bank_name'                  => $notaris?->bank_name,
                        'bank_account_number'        => $notaris?->bank_account_number,
                        'bank_account_holder'        => $notaris?->bank_account_holder,
                        'notes'                      => "Komisi pengerjaan order {$request->request_number} (" . ($request->service->name ?? 'Layanan') . ")",
                    ]);
                }
            }

            Log::info("✅ [NotarisService] Order completed: {$request->request_number}. Komisi Rp {$request->notaris_fee} dicatat.");
        });

        return $request->fresh();
    }

    // ==========================================================
    // 5. MANAJEMEN PENCAIRAN KOMISI (PAYOUTS)
    // ==========================================================

    /**
     * Notaris mengajukan permohonan penarikan saldo komisi
     */
    public function requestPayout(int $notarisProfileId, float $amount, ?string $notes = null): NotarisPayout
    {
        $profile = $this->notarisRepo->getProfileById($notarisProfileId);
        if (!$profile) {
            throw new Exception('Profil notaris tidak ditemukan.');
        }

        if (empty($profile->bank_name) || empty($profile->bank_account_number)) {
            throw new Exception('Data rekening bank belum lengkap.');
        }

        if ($amount < 100000) {
            throw new Exception('Batas minimum penarikan adalah Rp 100.000.');
        }

        if ($amount > $profile->available_balance) {
            throw new Exception('Nominal penarikan melebihi saldo yang tersedia.');
        }

        return $this->notarisRepo->createPayout([
            'payout_number'       => NotarisPayout::generatePayoutNumber(),
            'notaris_profile_id'  => $profile->id,
            'amount'              => $amount,
            'status'              => NotarisConstants::PAYOUT_PENDING,
            'bank_name'           => $profile->bank_name,
            'bank_account_number' => $profile->bank_account_number,
            'bank_account_holder' => $profile->bank_account_holder,
            'requested_by'        => auth()->id(),
            'notes'               => $notes ?: 'Permohonan penarikan saldo komisi oleh notaris rekanan.',
        ]);
    }

    /**
     * Finance menyetujui pencairan komisi notaris
     */
    public function approvePayout(int $payoutId, User $financeUser): NotarisPayout
    {
        $payout = NotarisPayout::findOrFail($payoutId);
        if ($payout->status !== NotarisConstants::PAYOUT_PENDING) {
            throw new Exception('Hanya payout pending yang dapat disetujui.');
        }

        $payout->update([
            'status'      => NotarisConstants::PAYOUT_APPROVED,
            'approved_by' => $financeUser->id,
        ]);

        return $payout->fresh();
    }

    /**
     * Finance mengunggah bukti transfer dan menandai payout telah dibayarkan
     */
    public function markPayoutPaid(int $payoutId, ?UploadedFile $proofFile, User $financeUser): NotarisPayout
    {
        $payout = NotarisPayout::findOrFail($payoutId);
        $proofPath = null;

        if ($proofFile) {
            $proofPath = $proofFile->store('notaris-payout-proofs', 'public');
        }

        $payout->update([
            'status'             => NotarisConstants::PAYOUT_PAID,
            'payout_date'        => now(),
            'payment_proof_path' => $proofPath ?? $payout->payment_proof_path,
            'approved_by'        => $payout->approved_by ?? $financeUser->id,
        ]);

        return $payout->fresh();
    }

    /**
     * CASE 8: Memproses pembatalan pesanan dan kalkulasi refund dana customer.
     *
     * @param int $requestId
     * @param array $data
     * @return NotarisServiceRequest
     */
    public function processCancellationAndRefund(int $requestId, array $data): NotarisServiceRequest
    {
        $request = $this->notarisRepo->getRequestById($requestId);
        if (!$request) {
            throw new Exception('Permintaan layanan legalitas tidak ditemukan.');
        }

        if ($request->status === NotarisConstants::STATUS_COMPLETED) {
            throw new Exception('Pesanan yang telah selesai tidak dapat dibatalkan.');
        }

        $cancelledBy = $data['cancelled_by_type'] ?? 'customer';
        $totalPaid = (float) $request->total_package_price;

        // Jika pembatalan oleh Notaris / Admin, tidak boleh ada pemotongan biaya riil (Full Refund 100%)
        if ($cancelledBy === 'notaris' || $cancelledBy === 'admin') {
            $cancellationFee = 0.00;
        } else {
            $cancellationFee = max(0.00, (float) ($data['cancellation_fee'] ?? 0.00));
            // Cancellation fee tidak boleh melebihi total bayar
            if ($cancellationFee > $totalPaid) {
                $cancellationFee = $totalPaid;
            }
        }

        $refundAmount = max(0.00, $totalPaid - $cancellationFee);

        // Upload bukti transfer refund jika ada
        $refundProofPath = null;
        if (!empty($data['refund_proof_file']) && $data['refund_proof_file'] instanceof UploadedFile) {
            $refundProofPath = $data['refund_proof_file']->store('notaris-refund-proofs', 'public');
        }

        $admin = $data['admin_user'] ?? auth()->user();

        // Update request fields
        $updatePayload = [
            'status'                => NotarisConstants::STATUS_CANCELLED,
            'payment_status'        => NotarisConstants::PAYMENT_REFUNDED,
            'cancelled_by_type'     => $cancelledBy,
            'cancellation_reason'   => $data['cancellation_reason'] ?? 'Pesanan dibatalkan.',
            'cancellation_fee'      => $cancellationFee,
            'refund_amount'         => $refundAmount,
            'refund_bank_name'      => $data['refund_bank_name'] ?? null,
            'refund_account_number' => $data['refund_account_number'] ?? null,
            'refund_account_holder' => $data['refund_account_holder'] ?? null,
            'refunded_at'           => now(),
            'admin_notes'           => trim(($request->admin_notes ? $request->admin_notes . "\n" : '') . 
                                        "[Refund Case 8 - " . now()->format('Y-m-d H:i') . "]: Dibatalkan oleh {$cancelledBy}. " .
                                        "Biaya Batal: Rp " . number_format($cancellationFee, 0, ',', '.') . 
                                        ", Refund: Rp " . number_format($refundAmount, 0, ',', '.') . 
                                        " diproses oleh " . ($admin?->name ?? 'Admin')),
        ];

        if ($refundProofPath) {
            $updatePayload['refund_proof_path'] = $refundProofPath;
        }

        // Penyesuaian hak bayar komisi: Jika notaris berhak atas cancellation fee riil dokumen
        // maka hak bersih notaris diset sejumlah cancellation fee tersebut. Urban fee diset 0.
        if ($cancellationFee > 0) {
            $updatePayload['notaris_fee'] = $cancellationFee;
            $updatePayload['urban_fee'] = 0.00;
        } else {
            $updatePayload['notaris_fee'] = 0.00;
            $updatePayload['urban_fee'] = 0.00;
        }

        $this->notarisRepo->updateRequest($request, $updatePayload);

        Log::info("🛑 [NotarisService] Order #{$request->request_number} CANCELLED & REFUNDED. Type: {$cancelledBy}, Fee: {$cancellationFee}, Refund: {$refundAmount}");

        return $request->fresh();
    }

    // ==========================================================
    // 7. INTEGRASI BUNDLING INVOICE MANUAL (ADMIN VO & PO)
    // ==========================================================

    /**
     * Buat draft NotarisServiceRequest tertaut ke transaksi Invoice Manual (VO / PO Kontrak Awal)
     * saat admin memilih opsi "Masuk Rekanan Notaris".
     *
     * Status awal: payment_status = unpaid, status = pending (belum aktif sebelum Finance approve settlement).
     */
    public function createManualBundlingRequest(
        Transaction $transaction,
        NotarisServiceModel $service,
        float $rentAmount,
        float $bundlingAmount,
        ?NotarisProfile $notarisProfile = null,
        ?Contract $contract = null,
        ?string $notes = null
    ): NotarisServiceRequest {
        $existing = NotarisServiceRequest::where('transaction_id', $transaction->id)->first();
        if ($existing) {
            return $existing;
        }

        $decomp = $this->calculateFeeDecomposition($service, [
            'vo_price'            => max(0.0, $rentAmount),
            'custom_agreed_price' => max(0.0, $bundlingAmount),
            'notaris_profile_id'  => $notarisProfile?->id,
        ]);

        $requestNumber = NotarisServiceRequest::generateRequestNumber();

        $servicePrefix = $transaction->room_type === 'Layanan Legalitas'
            ? 'Add-on Legalitas (' . $service->name . ')'
            : 'Bundling Invoice Manual ' . $transaction->room_type;

        return NotarisServiceRequest::create([
            'request_number'           => $requestNumber,
            'user_id'                  => $transaction->user_id,
            'applicant_name'           => $transaction->nama_lengkap ?: 'Pemohon',
            'contract_id'              => $contract?->id,
            'transaction_id'           => $transaction->id,
            'notaris_profile_id'       => $notarisProfile?->id,
            'notaris_service_id'       => $service->id,
            'location_id'              => $transaction->location_id,
            'company_name'             => $transaction->company_name,
            'service_details'          => trim($servicePrefix . ($notes ? ' — ' . $notes : '')),
            'total_package_price'      => $decomp['total_package_price'],
            'vo_component_price'       => $decomp['vo_component_price'],
            'agreed_price'             => $decomp['agreed_price'],
            'official_fee_passthrough' => $decomp['official_fee_passthrough'],
            'net_service_price'        => $decomp['net_service_price'],
            'notaris_fee_percentage'   => $decomp['notaris_fee_percentage'],
            'notaris_fee'              => $decomp['notaris_fee'],
            'urban_fee'                => $decomp['urban_fee'],
            'referral_code'            => null,
            'referral_type'            => NotarisConstants::REFERRAL_NONE,
            'referral_user_id'         => null,
            'referral_fee_amount'      => 0,
            'discount_amount'          => 0,
            'discount_sponsor'         => NotarisConstants::SPONSOR_NONE,
            'payment_status'           => NotarisConstants::PAYMENT_UNPAID,
            'payment_type'             => 'manual',
            'midtrans_order_id'        => null,
            'status'                   => NotarisConstants::STATUS_PENDING,
            'admin_notes'              => 'Dibuat dari Invoice Manual #' . $transaction->order_id,
        ]);
    }

    /**
     * Aktifkan NotarisServiceRequest tertaut saat Invoice Manual Bundling disetujui Finance (settlement).
     * Bersifat idempoten dan tidak memicu pembuatan kontrak VO ganda.
     */
    public function activateManualBundlingForTransaction(
        Transaction $transaction,
        ?Contract $contract = null,
        ?int $actorId = null
    ): ?NotarisServiceRequest {
        if (! \Illuminate\Support\Facades\Schema::hasTable('notaris_service_requests')) {
            return null;
        }

        $req = NotarisServiceRequest::where('transaction_id', $transaction->id)->first();
        if (! $req) {
            return null;
        }

        $linkedContractId = $contract?->id ?? $req->contract_id ?? $transaction->contract?->id;

        if ($req->payment_status === NotarisConstants::PAYMENT_PAID) {
            if ($linkedContractId && ! $req->contract_id) {
                $req->update(['contract_id' => $linkedContractId]);
            }
            return $req->fresh();
        }

        $hasNotaris = ! empty($req->notaris_profile_id);
        $updatePayload = [
            'payment_status' => NotarisConstants::PAYMENT_PAID,
            'paid_at'        => now(),
            'contract_id'    => $linkedContractId,
            'status'         => $hasNotaris ? NotarisConstants::STATUS_ASSIGNED : NotarisConstants::STATUS_PAID,
        ];

        if ($hasNotaris) {
            $updatePayload['assigned_at'] = $req->assigned_at ?? now();
            $updatePayload['assigned_by'] = $req->assigned_by ?? ($actorId ?? auth()->id());
        }

        $req->update($updatePayload);

        Log::info("✅ [NotarisService] Manual Bundling Request #{$req->request_number} activated on settlement (status: {$updatePayload['status']})");

        return $req->fresh();
    }

    /**
     * Buat atau perbarui draft NotarisServiceRequest pada invoice manual yang masih pending.
     */
    public function syncManualBundlingRequest(
        Transaction $transaction,
        NotarisServiceModel $service,
        float $rentAmount,
        float $bundlingAmount,
        ?NotarisProfile $notarisProfile = null,
        ?Contract $contract = null,
        ?string $notes = null
    ): ?NotarisServiceRequest {
        if (! \Illuminate\Support\Facades\Schema::hasTable('notaris_service_requests')) {
            return null;
        }

        $existing = NotarisServiceRequest::where('transaction_id', $transaction->id)->first();
        if (! $existing) {
            return $this->createManualBundlingRequest(
                $transaction,
                $service,
                $rentAmount,
                $bundlingAmount,
                $notarisProfile,
                $contract,
                $notes
            );
        }

        abort_if(
            $existing->payment_status === NotarisConstants::PAYMENT_PAID,
            422,
            'Order notaris tertaut sudah lunas dan tidak dapat diubah.'
        );

        $decomp = $this->calculateFeeDecomposition($service, [
            'vo_price'            => max(0.0, $rentAmount),
            'custom_agreed_price' => max(0.0, $bundlingAmount),
            'notaris_profile_id'  => $notarisProfile?->id,
        ]);

        $servicePrefix = $transaction->room_type === 'Layanan Legalitas'
            ? 'Add-on Legalitas (' . $service->name . ')'
            : 'Bundling Invoice Manual ' . $transaction->room_type;

        $existing->update([
            'contract_id'              => $contract?->id ?? $existing->contract_id,
            'notaris_profile_id'       => $notarisProfile?->id,
            'notaris_service_id'       => $service->id,
            'company_name'             => $transaction->company_name,
            'service_details'          => trim($servicePrefix . ($notes ? ' — ' . $notes : '')),
            'total_package_price'      => $decomp['total_package_price'],
            'vo_component_price'       => $decomp['vo_component_price'],
            'agreed_price'             => $decomp['agreed_price'],
            'official_fee_passthrough' => $decomp['official_fee_passthrough'],
            'net_service_price'        => $decomp['net_service_price'],
            'notaris_fee_percentage'   => $decomp['notaris_fee_percentage'],
            'notaris_fee'              => $decomp['notaris_fee'],
            'urban_fee'                => $decomp['urban_fee'],
        ]);

        return $existing->fresh();
    }

    /**
     * Hapus draft NotarisServiceRequest yang belum dibayar ketika bundling dihapus dari invoice pending.
     */
    public function removeUnpaidManualBundlingRequest(Transaction $transaction): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('notaris_service_requests')) {
            return;
        }

        $existing = NotarisServiceRequest::where('transaction_id', $transaction->id)->first();
        if (! $existing) {
            return;
        }

        abort_if(
            $existing->payment_status === NotarisConstants::PAYMENT_PAID,
            422,
            'Order notaris tertaut sudah lunas dan tidak dapat dihapus.'
        );

        $existing->delete();
    }
}
