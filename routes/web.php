<?php

use App\Http\Controllers\Booking\BonusController;

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use Midtrans\Config;
use Midtrans\Snap;
use App\Http\Controllers\Booking\TransactionController;
use App\Http\Controllers\Booking\InvoiceController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\Mails\MailController;
use App\Http\Controllers\Mitra\MitraController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleController;
use Illuminate\Support\Facades\Artisan;
use App\Models\Mitra;
use App\Mail\MitraNotificationMail;
use Illuminate\Support\Facades\Mail;
use App\Mail\TransactionSettledMail;
use App\Models\Transaction;
use App\Http\Controllers\Booking\BookingApiController;
use App\Http\Controllers\Booking\ServicePriceController;
use App\Http\Controllers\Booking\LunchOptionController;
use App\Http\Controllers\Backend\MitraPanel\MitraAccessController;
use App\Http\Controllers\Mails\DocumentController; 
use App\Http\Controllers\Booking\SuratController as CustomerSuratController;
use App\Http\Controllers\Booking\ContractController;
use App\Http\Controllers\Backend\Admin\PublicContractController;
use App\Http\Controllers\Booking\PaymentController;
use App\Http\Controllers\Notification\BrowserNotificationController;
use App\Http\Controllers\Booking\BookingHistoryController;
use App\Http\Controllers\Booking\AffiliateCustomerController;
use App\Http\Controllers\Booking\AffiliateReferralController;


    Route::get('cities', [BookingApiController::class, 'getCities']);
    Route::get('locations', [BookingApiController::class, 'getLocations']);
    Route::get('rooms', [BookingApiController::class, 'getRooms']);
    Route::get('rooms/{id}', [BookingApiController::class, 'getRoomDetails']);
    Route::get('room-types', [BookingApiController::class, 'getRoomTypes']);
    Route::get('room-photos', [BookingApiController::class, 'getServicePhotos']);
    Route::get('service-prices/{roomId}', [BookingApiController::class, 'getServicePriceByRoom']);
    Route::get('/get-service-price', [ServicePriceController::class, 'getServicePrice']);
    Route::get('/virtual-office-packages', [ServicePriceController::class, 'getVirtualOfficePackages'])->name('virtual-office-packages');
    Route::get('/coworking-passes', [App\Http\Controllers\Booking\ServicePriceController::class, 'getCoworkingPasses']);
    // Event Space Prices
    Route::get('/event-space-prices', [App\Http\Controllers\Booking\ServicePriceController::class, 'getEventSpacePrices']);
    Route::post('/promo/check', [BookingApiController::class, 'checkPromo'])->name('promo.check');

Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store')->middleware('auth');
Route::post('/midtrans/callback', [TransactionController::class, 'notificationHandler'])->name('midtrans.callback');
Route::post('/midtrans/notification', [TransactionController::class, 'notificationHandler'])->name('midtrans.notification');
Route::get('/invoice/{order_id}', [InvoiceController::class, 'generate'])->name('invoice.generate');
Route::get('/profile/{id}/edit', [ProfileController::class, 'edit'])->name('profile.edit')->middleware('auth');
Route::put('/profile/{id}', [ProfileController::class, 'update'])->name('profile.update')->middleware('auth');
Route::get('/profile-status', [ProfileController::class, 'showDashboard'])->name('profile.dashboard')->middleware('auth');
Route::post('/dashboard/mitra', [MitraController::class, 'store'])
    ->name('dashboard.mitra')
    ->middleware(['auth', 'throttle:5,1']);
Route::get('auth/google', [GoogleController::class, 'redirectToGoogle']);
Route::get('auth/callback', [GoogleController::class, 'handleGoogleCallback']);
Route::get('/policy-modal/{type}', [App\Http\Controllers\PolicyModalController::class, 'show'])->name('policy.modal');
Route::get('/midtrans/return', [PaymentController::class, 'handleReturn'])->name('midtrans.return');

Route::prefix('payment')->name('payment.')->group(function () {
    Route::get('/finish', [TransactionController::class, 'paymentFinish'])->name('finish');
    Route::get('/error', [TransactionController::class, 'paymentError'])->name('error');
    Route::get('/unfinish', [TransactionController::class, 'paymentUnfinish'])->name('unfinish');
});

// ============================================
// AFFILIATE SYSTEM (Public Referral Landing)
// ============================================
Route::get('/ref/{token}', [AffiliateReferralController::class, 'handle'])->name('affiliate.referral');

// ====================================================
// LAYANAN LEGALITAS & NOTARIS TERINTEGRASI (CUSTOMER)
// ====================================================
use App\Http\Controllers\Booking\NotarisCustomerController;

Route::get('/legalitas', [NotarisCustomerController::class, 'catalog'])->name('notaris.catalog');
Route::get('/legalitas/{id}/order', [NotarisCustomerController::class, 'orderForm'])->name('notaris.order_form');
Route::post('/legalitas/checkout', [NotarisCustomerController::class, 'checkout'])->name('notaris.checkout')->middleware('auth');
Route::post('/legalitas/validate-promo', [NotarisCustomerController::class, 'validatePromo'])->name('notaris.validate_promo')->middleware('auth');
// Customer Legalitas Portal Routes
Route::get('/customer/legalitas', [NotarisCustomerController::class, 'myServices'])
    ->name('customer.legalitas.index')
    ->middleware('auth');
Route::get('/customer/legalitas/{id}', [NotarisCustomerController::class, 'showService'])
    ->name('customer.legalitas.show')
    ->middleware('auth');
Route::post('/customer/legalitas/{id}/pay', [NotarisCustomerController::class, 'payOrder'])
    ->name('customer.legalitas.pay_order')
    ->middleware('auth');

// Customer Document Management (Download, Inline Preview, Replace & Upload)
Route::get('/customer/legalitas/documents/{id}/download', [\App\Http\Controllers\Backend\NotarisPanel\DocumentController::class, 'download'])
    ->name('customer.legalitas.documents.download')
    ->middleware('auth');
Route::get('/customer/legalitas/documents/{id}/view', [\App\Http\Controllers\Backend\NotarisPanel\DocumentController::class, 'view'])
    ->name('customer.legalitas.documents.view')
    ->middleware('auth');
Route::post('/customer/legalitas/{id}/documents/{docId}/replace', [NotarisCustomerController::class, 'replaceDocument'])
    ->name('customer.legalitas.documents.replace')
    ->middleware('auth');
Route::post('/customer/legalitas/{id}/documents/upload', [NotarisCustomerController::class, 'uploadAdditionalDocument'])
    ->name('customer.legalitas.documents.upload')
    ->middleware('auth');

// Compatibility Aliases for /dashboard/legalitas
Route::get('/dashboard/legalitas', [NotarisCustomerController::class, 'myServices'])
    ->name('notaris.customer.my_services')
    ->middleware('auth');
Route::get('/dashboard/legalitas/{id}', [NotarisCustomerController::class, 'showService'])
    ->name('notaris.customer.show_service')
    ->middleware('auth');
Route::post('/dashboard/legalitas/{id}/pay', [NotarisCustomerController::class, 'payOrder'])
    ->name('notaris.customer.pay_order')
    ->middleware('auth');

Route::get('/notaris/register', [NotarisCustomerController::class, 'showRegisterForm'])
    ->name('notaris.register');
Route::post('/notaris/register', [NotarisCustomerController::class, 'submitRegister'])
    ->name('notaris.register.submit');

Route::post('/transactions/v2', [TransactionController::class, 'storeV2'])
    ->name('transactions.store.v2')
    ->middleware('auth');

// ============ API BONUS CUSTOMER ============
Route::prefix('api')->name('api.')->middleware('auth')->group(function () {
    Route::prefix('customer/bonus')->name('customer.bonus.')->group(function () {
        Route::get('/', [BonusController::class, 'index']);
        // Bonus meeting yang eligible untuk voucher di booking form (sebelum /{id}).
        Route::get('/eligible/meeting', [BonusController::class, 'eligibleForMeeting'])
            ->name('eligible.meeting');
        Route::get('/{id}', [BonusController::class, 'show']);
        Route::get('/usage-history/all', [BonusController::class, 'usageHistory']);
        Route::get('/monthly/overview', [BonusController::class, 'monthlyOverview'])
            ->name('monthly.overview');
    });
    Route::get('/customer/bonus-claims/history', [BonusController::class, 'claimHistory'])
        ->name('customer.bonus-claims.history');

    Route::prefix('customer/cafe-vouchers')->name('customer.cafe-vouchers.')->group(function () {
        Route::get('/eligible', [\App\Http\Controllers\Booking\CafeVoucherController::class, 'eligible'])->name('eligible');
        Route::get('/claims', [\App\Http\Controllers\Booking\CafeVoucherController::class, 'claims'])->name('claims');
    });

    Route::prefix('browser-notifications')->name('browser-notifications.')->group(function () {
        Route::get('/pending', [BrowserNotificationController::class, 'getPendingNotifications']);
    });

    // ✅ TAMBAHAN: Database Notification API
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/unread-count', [BrowserNotificationController::class, 'unreadCount']);
        Route::post('/{notificationId}/mark-read', [BrowserNotificationController::class, 'markAsRead']);
        Route::post('/mark-all-read', [BrowserNotificationController::class, 'markAllAsRead']);
    });
});

Route::middleware(['auth', 'superadmin'])->get('/test-midtrans-connection', function() {
    abort_if(app()->isProduction(), 404);
    try {
        \Midtrans\Config::$serverKey = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = false;
        \Midtrans\Config::$isSanitized = true;

        $params = [
            'transaction_details' => [
                'order_id' => 'TEST-' . time(),
                'gross_amount' => 10000,
            ]
        ];

        $snapToken = \Midtrans\Snap::getSnapToken($params);

        return response()->json([
            'success' => true,
            'message' => 'Koneksi Midtrans BERHASIL',
            'snap_token' => $snapToken,
            'environment' => 'sandbox'
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Koneksi Midtrans GAGAL',
            'error' => $e->getMessage(),
            'environment' => 'sandbox'
        ], 500);
    }
});

// Route Service Worker untuk Push Notification
Route::get('/service-worker.js', function () {
    $path = public_path('service-worker.js');
    if (!file_exists($path)) {
        abort(404);
    }
    return response()->file($path, [
        'Content-Type' => 'application/javascript',
        'Service-Worker-Allowed' => '/',
    ]);
});

// Root route - tampilkan Beranda publik langsung di '/' saat belum login (guest),
// dan arahkan ke '/dashboard/home' saat sudah login.
Route::get('/', [AuthController::class, 'publicHome'])->name('home');

// Auth Routes (tidak perlu middleware auth) - HALAMAN PUBLIK
Route::get('/beforelogin', function () {
    return view('layouts.auth.beforelogin');
})->name('beforelogin');

Route::get('/register', function () {
    return view('layouts.auth.register');
})->name('register');

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

// Email Verification Routes (Opsi 1: SMTP info@urbanoffice.id)
Route::get('/email/verify', function () {
    return view('layouts.auth.verify-email');
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (\Illuminate\Http\Request $request, $id, $hash) {
    $user = \App\Models\User::findOrFail($id);

    if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
        abort(403, 'Tautan verifikasi email tidak valid.');
    }

    if (! $user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();
        event(new \Illuminate\Auth\Events\Verified($user));
    }

    if (! empty($user->email)) {
        \App\Models\Transaction::withoutGlobalScopes()
            ->whereNull('user_id')
            ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim((string) $user->email))])
            ->update(['user_id' => $user->id]);
    }

    // Jika dibuka di browser yang sudah login sebagai user tersebut, langsung arahkan ke halaman Kontrak
    if (\Illuminate\Support\Facades\Auth::check() && (int) \Illuminate\Support\Facades\Auth::id() === (int) $user->id) {
        return redirect()->route('customer.contracts.index')
            ->with('success', 'Email berhasil diverifikasi! Transaksi dan kontrak Anda kini sudah tersinkronisasi.');
    }

    // Jika dibuka dari HP / tab lain yang belum login (atau sedang login akun berbeda),
    // arahkan ke halaman Beranda publik ('/') dan buka popup login secara otomatis.
    return redirect()->route('home')
        ->with('open_auth_modal', true)
        ->with('verified_email', $user->email)
        ->with('verified_success', 'Email ' . $user->email . ' berhasil diverifikasi! Silakan masuk untuk melihat kontrak Anda.')
        ->with('auth_redirect_to', route('customer.contracts.index'))
        ->with('success', 'Email ' . $user->email . ' berhasil diverifikasi! Silakan masuk atau refresh halaman Kontrak Anda.');
})->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

Route::post('/email/verification-notification', function (\Illuminate\Http\Request $request) {
    if ($request->user()->hasVerifiedEmail()) {
        return redirect()->route('dashboard.home');
    }
    $request->user()->sendEmailVerificationNotification();
    return back()->with('status', 'verification-link-sent');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::post('/email/verification-resend-guest', [AuthController::class, 'resendGuestVerification'])
    ->middleware('throttle:3,1')
    ->name('verification.resend.guest');

Route::get('/forgotpassword', function () {
    return view('layouts.auth.forgotpassword');
})->name('password.request');

// Route API/POST untuk mengirim OTP
Route::post('/forgot-password/send-otp', [ForgotPasswordController::class, 'sendOtp'])
    ->middleware('throttle:5,1')
    ->name('password.send_otp');

// Route API/POST untuk verifikasi OTP (dari modal)
Route::post('/forgot-password/verify-otp', [ForgotPasswordController::class, 'verifyOtp'])
    ->middleware('throttle:5,1')
    ->name('password.verify_otp');

// Route standar Laravel untuk form Ganti Password (setelah verifikasi OTP berhasil)
// Ini harus merujuk ke method yang menangani tampilan form reset password (biasanya di Auth Controller)
Route::get('/reset-password/{token}', function ($token) {
    // Anda harus membuat view ini untuk form ganti password
    return view('layouts.auth.reset-password', ['token' => $token, 'email' => request()->email]); 
})->name('password.reset');

Route::post('/reset-password', [ForgotPasswordController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('password.update');


// Login routes dengan controller
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Logout route dengan controller
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Components route (tidak perlu auth)
Route::get('/components/sidebar', function () {     
    return response(view('layouts.components.sidebar')->render())
           ->header('Content-Type', 'text/html');
})->name('sidebar');

Route::get('/transaction/{id}', [TransactionController::class, 'show'])
    ->middleware('auth')
    ->name('dashboard.transaction.show');

Route::get('/check-mitra-status', [MitraAccessController::class, 'checkStatus'])
    ->name('check.mitra.status')
    ->middleware('auth');

Route::get('/lunch-options', [LunchOptionController::class, 'getByLocation']);
Route::get('/lunch-options/location/{locationId}', [LunchOptionController::class, 'getByLocation']);

// Public Deals & Promos Route
Route::get('/deals', [\App\Http\Controllers\Promo\CustomerPromoController::class, 'deals'])->name('deals');

// Home Dashboard Route (Terbuka untuk Guest & User Login)
Route::get('/dashboard/home', [App\Http\Controllers\AuthController::class, 'hide'])
    ->name('dashboard.home');

// Booking Form Route: Terbuka untuk guest dan user login (login diminta tepat sebelum Snap Payment)
Route::get('/dashboard/bookingform', function (\Illuminate\Http\Request $request) {
    $user = auth()->user();
    if ($user) {
        $user->setRelation('promos', $user->activeClaimedPromos());
    }

    $publicPromos = App\Models\Promo::activePublicDiscountBanners()
        ->with('type')
        ->get();

    $pendingPoInstallment = null;
    if ($user && config('private_office.enabled', true)) {
        $userFilter = function ($q) use ($user) {
            $q->where(function ($query) use ($user) {
                $query->whereNotNull('user_id')->where('user_id', $user->id);
            });
            if ($user->email_verified_at !== null) {
                $q->orWhere(function ($query) use ($user) {
                    $query->whereNull('user_id')->where('email', $user->email);
                });
            }
        };

        $contractWithPending = App\Models\Contract::where('type', 'Private Office')
            ->whereNotNull('po_snapshot')
            ->whereIn('status', ['active', 'draft'])
            ->whereHas('transaction', $userFilter)
            ->whereExists(function ($query) {
                $query->select(Illuminate\Support\Facades\DB::raw(1))
                    ->from('po_lease_installments')
                    ->whereColumn('po_lease_installments.contract_id', 'contracts.id')
                    ->whereNull('po_lease_installments.paid_at');
            })
            ->latest('id')
            ->first();

        if ($contractWithPending) {
            $nextInstallment = Illuminate\Support\Facades\DB::table('po_lease_installments')
                ->where('contract_id', $contractWithPending->id)
                ->whereNull('paid_at')
                ->orderBy('position')
                ->first();

            $totalInstallments = Illuminate\Support\Facades\DB::table('po_lease_installments')
                ->where('contract_id', $contractWithPending->id)
                ->count();

            if ($nextInstallment) {
                $snapshot = $contractWithPending->po_snapshot ?? [];
                $room = $snapshot['room'] ?? [];
                $location = $snapshot['location'] ?? [];
                $roomNumber = $room['number'] ?? $contractWithPending->transaction?->room?->room_number ?? '';
                $locationName = $location['name'] ?? $contractWithPending->transaction?->location?->name ?? '';

                $pendingPoInstallment = [
                    'contract_id'       => $contractWithPending->id,
                    'contract_number'   => $contractWithPending->contract_number ?: ('Draft — ' . ($contractWithPending->transaction?->order_id ?? $contractWithPending->id)),
                    'unit_label'        => trim("Unit {$roomNumber} — {$locationName}", ' —'),
                    'position'          => $nextInstallment->position,
                    'total_position'    => $totalInstallments,
                    'amount'            => (int) $nextInstallment->amount,
                    'due_date'          => $nextInstallment->due_date ? Carbon\Carbon::parse($nextInstallment->due_date)->locale('id')->translatedFormat('d M Y') : null,
                ];
            }
        }
    }

    return view('layouts.dashboard.bookingform', compact('user', 'publicPromos', 'pendingPoInstallment'));
})->name('dashboard.booking')->middleware('feature.maintenance:booking');

// Customer Cafe & F&B Catalog (Guest-First: dapat dijelajahi tanpa login; checkout tetap dilindungi auth)
Route::get('/dashboard/cafe', [\App\Http\Controllers\Booking\CafeOrderController::class, 'index'])->name('dashboard.cafe');

// Dashboard Routes (DILINDUNGI AUTH GUARD) - Semua route dashboard privat wajib login
Route::prefix('dashboard')->name('dashboard.')->middleware('auth')->group(function () {
    
    Route::get('/calls', function () {
        $user = App\Http\Controllers\AuthController::getUser();
        return view('layouts.dashboard.calls', compact('user'));
    })->name('calls');

    Route::get('/mails', [MailController::class, 'mailContent'])->name('mails');

    // Customer Promo Routes (Private)
    Route::get('/my-vouchers', [\App\Http\Controllers\Promo\CustomerPromoController::class, 'myVouchers'])->name('my-vouchers');
    Route::post('/promo/claim', [\App\Http\Controllers\Promo\CustomerPromoController::class, 'claim'])->name('promo.claim');

    Route::prefix('mails')->name('mails.')->group(function () {
        Route::get('/transaction/{transaction}/messages', 
            [\App\Http\Controllers\Mails\CustomerMessageController::class, 'getTransactionMessages'])
            ->name('transaction.messages.get');
        
        Route::post('/transaction/{transaction}/message', 
            [\App\Http\Controllers\Mails\CustomerMessageController::class, 'store'])
            ->name('transaction.message.store');
        
        Route::post('/transaction/{transaction}/mark-read', 
            [\App\Http\Controllers\Mails\CustomerMessageController::class, 'markAsRead'])
            ->name('transaction.mark-read');

        // DOCUMENTS ROUTES (Virtual Office)
        Route::prefix('documents')->name('documents.')->group(function () {
            // Get all documents for a transaction
            Route::get('/transaction/{transaction}', 
                [\App\Http\Controllers\Mails\DocumentController::class, 'index'])
                ->name('index');
            
            // Check document status for a transaction
            Route::get('/status/{transaction}', 
                [\App\Http\Controllers\Mails\DocumentController::class, 'status'])
                ->name('status');
            
            // Upload new document
            Route::post('/upload', 
                [\App\Http\Controllers\Mails\DocumentController::class, 'store'])
                ->name('upload');

            Route::put('/{document}', 
                [\App\Http\Controllers\Mails\DocumentController::class, 'update'])
                ->name('update');
            
            Route::patch('/{document}', 
                [\App\Http\Controllers\Mails\DocumentController::class, 'update'])
                ->name('update.patch');
            
            // Delete document (only pending)
            Route::delete('/{document}', 
                [\App\Http\Controllers\Mails\DocumentController::class, 'destroy'])
                ->name('destroy');
            
            // Verify document (admin only - butuh middleware admin)
            Route::post('/{document}/verify', 
                [\App\Http\Controllers\Mails\DocumentController::class, 'verify'])
                ->name('verify')
                ->middleware('admin'); // Pastikan middleware admin ada
        });
    });

    Route::get('/invoice', [InvoiceController::class, 'index'])->name('invoice');
    Route::get('/invoice/search', [InvoiceController::class, 'searchByNumber'])->name('invoice.search');
    Route::post('/invoice/{order_id}/sync', [InvoiceController::class, 'syncStatus'])->name('invoice.sync');

    // Customer Booking History & Lease Modifications
    Route::get('/history', [BookingHistoryController::class, 'index'])->name('history');
    Route::post('/history/{id}/extend', [BookingHistoryController::class, 'extend'])->name('history.extend');
    Route::post('/history/{id}/reschedule', [BookingHistoryController::class, 'reschedule'])->name('history.reschedule');
    Route::post('/history/{id}/add-participants', [BookingHistoryController::class, 'addParticipants'])->name('history.add-participants');
    Route::post('/history/{id}/check-status', [BookingHistoryController::class, 'checkPaymentStatus'])->name('history.check-status');
    Route::post('/history/{id}/change-payment-method', [BookingHistoryController::class, 'changePaymentMethod'])
        ->middleware('throttle:15,1')
        ->name('history.change-payment-method');
    Route::post('/history/{id}/cancel-pending-child', [BookingHistoryController::class, 'cancelPendingChild'])->name('history.cancel-pending-child');
    Route::get('/history/{id}/cafe-options', [BookingHistoryController::class, 'getCafeOptions'])->name('history.cafe-options');
    Route::post('/history/{id}/cafe-addon', [BookingHistoryController::class, 'orderCafeAddon'])->name('history.cafe-addon');

    // Customer Cafe & F&B Checkout (Wajib Login)
    Route::post('/cafe/checkout', [\App\Http\Controllers\Booking\CafeOrderController::class, 'checkout'])->name('cafe.checkout');

    Route::get('/reward', function () {
        $user = Auth::user();
        
        // Ambil data transaksi
        $transactions = Transaction::where('user_id', $user->id)
            ->whereIn('status', ['settlement', 'pending', 'failed'])
            ->orderBy('created_at', 'desc')
            ->paginate(5);
        
        $totalGross = $transactions->where('status', 'settlement')->sum('gross_amount');
        
        $grossByType = $transactions->where('status', 'settlement')
            ->groupBy('room_type')
            ->map(function($items) {
                return $items->sum('gross_amount');
            });
        
        // ✅ PATH YANG BENAR: layouts.dashboard.reward
        return view('layouts.dashboard.reward', compact('transactions', 'totalGross', 'grossByType'));
        
    })->name('reward');

    Route::get('/bookinginvoice', function () {
        $user = App\Http\Controllers\AuthController::getUser();
        return view('layouts.dashboard.bookinginvoice', compact('user'));
    })->name('bookinginvoice');

    Route::get('/mitra', function () {
        $user = App\Http\Controllers\AuthController::getUser();
        return view('layouts.dashboard.mitra', compact('user'));
    })->name('mitra');

    Route::get('/prosesmitra', function () {
        $user = App\Http\Controllers\AuthController::getUser();
        return view('layouts.dashboard.prosesmitra', compact('user'));
    })->name('prosesmitra');

    Route::get('/mitraform', function () {
        $user = App\Http\Controllers\AuthController::getUser();
        return view('layouts.dashboard.mitraform', compact('user'));
    })->name('mitraform');

    Route::get('/profile', function () {
        $user = App\Http\Controllers\AuthController::getUser();
        return view('layouts.dashboard.profile', compact('user'));
    })->name('profile');

        // ✅ KOTAK SURAT CUSTOMER
    Route::prefix('my-surats')->name('surats.')->group(function () {
        Route::get('/', [CustomerSuratController::class, 'index'])->name('index');
        Route::get('/{surat}', [CustomerSuratController::class, 'show'])->name('show');
        Route::get('/{surat}/download', [CustomerSuratController::class, 'download'])->name('download');
        Route::post('/{surat}/mark-read', [CustomerSuratController::class, 'markAsRead'])->name('mark-read');
    });

});

// ============================================
// CUSTOMER AFFILIATE PORTAL (Authenticated)
// ============================================
Route::middleware(['auth'])->prefix('dashboard/affiliate')->name('customer.affiliate.')->group(function () {
    Route::get('/', [AffiliateCustomerController::class, 'index'])->name('index');
    Route::get('/join', [AffiliateCustomerController::class, 'index'])->name('join');
    Route::post('/register', [AffiliateCustomerController::class, 'register'])->name('register');
    Route::post('/update-bank', [AffiliateCustomerController::class, 'updateBank'])->name('update-bank');
    Route::get('/proof/{id}', [AffiliateCustomerController::class, 'viewProof'])->name('proof');
});

Route::middleware(['auth'])->group(function() {
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
});

$serveMessageAttachment = function (string $directory, string $filename) {
    if ($filename !== basename($filename) || str_contains($filename, '..') || ! preg_match('/^[A-Za-z0-9._-]+$/', $filename)) {
        abort(404);
    }

    $user = auth()->user();
    if (! in_array($user->role, ['admin', 'finance', 'superadmin'], true)) {
        $authorized = \App\Models\Message::whereIn('attachment', [
                "message-attachments/{$filename}",
                "message_attachments/{$filename}",
                $filename,
            ])
            ->where(fn ($q) => $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id))
            ->exists();
        abort_unless($authorized, 403);
    }

    $baseDir = realpath(storage_path('app/public/' . $directory));
    $path = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $filename) : false;

    if (! $path || ! is_file($path) || ! str_starts_with($path, $baseDir . DIRECTORY_SEPARATOR)) {
        abort(404);
    }

    $mime = mime_content_type($path) ?: 'application/octet-stream';

    return response()->file($path, [
        'Content-Type' => $mime,
        'Content-Length' => filesize($path),
        'Content-Disposition' => 'inline; filename="' . $filename . '"',
        'Cache-Control' => 'private, no-store',
    ]);
};

Route::middleware('auth')->get('/serve-attachment/{filename}', function (string $filename) use ($serveMessageAttachment) {
    return $serveMessageAttachment('message-attachments', $filename);
})->name('serve.attachment');

Route::middleware('auth')->get('/message-attachments/{filename}', function (string $filename) use ($serveMessageAttachment) {
    return $serveMessageAttachment('message_attachments', $filename);
})->name('message.attachments');


// Update route modal di routes/web.php
Route::get('/get-modal', function () {
    $type = request()->get('type');

    if (!$type || !in_array($type, ['privacy-policy', 'terms-of-service'])) {
        return response()->json(['error' => 'Invalid or missing type parameter'], 400);
    }

    $viewPath = "layouts.components.{$type}";

    if (view()->exists($viewPath)) {
        return response()
            ->view($viewPath)
            ->header('Content-Type', 'text/html');
    }

    return response()->json(['error' => 'Modal not found'], 404);
})->name('get.modal');


Route::get('/profile-photo/{filename}', function (string $filename) {
    if ($filename !== basename($filename) || str_contains($filename, '..') || ! preg_match('/^[A-Za-z0-9._-]+$/', $filename)) {
        abort(404);
    }

    $baseDir = realpath(storage_path('app/public/profile-photos'));
    $path = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $filename) : false;

    if (! $path || ! is_file($path) || ! str_starts_with($path, $baseDir . DIRECTORY_SEPARATOR)) {
        abort(404);
    }

    $mimeType = mime_content_type($path) ?: 'application/octet-stream';
    return response()->file($path, ['Content-Type' => $mimeType]);
});


// ============================================
// CONTRACT & ADDENDUM (Customer)
// ============================================
Route::middleware(['auth'])->prefix('customer')->group(function () {
    Route::get('/contracts', [ContractController::class, 'index'])->name('customer.contracts.index');
    Route::get('/contracts/invoice-preview/{invoice}', [ContractController::class, 'invoicePreview'])
        ->middleware('throttle:30,1')->name('customer.contracts.invoice-preview');
    Route::get('/contracts/{contract}/preview', [ContractController::class, 'preview'])->name('customer.contracts.preview');
    Route::get('/contracts/{contract}/download', [ContractController::class, 'download'])->name('customer.contracts.download');
    Route::get('/contracts/{contract}/renew', [ContractController::class, 'renewForm'])->name('customer.contracts.renew.form');
    Route::post('/contracts/{contractId}/renew', [ContractController::class, 'renewProcess'])->name('customer.contracts.renew.process');
    Route::get('/contracts/{contract}/po-renew', [ContractController::class, 'poRenewForm'])->name('customer.contracts.po_renew.form');
    Route::post('/contracts/{contract}/po-renew', [ContractController::class, 'poRenewProcess'])->name('customer.contracts.po_renew.process');

    // Tanda tangan kontrak (Pihak Kedua)
    Route::post('/contracts/{contract}/sign', [ContractController::class, 'signContract'])->name('customer.contracts.sign');

    // Preview & Download Addendum Routes
    Route::get('/addendums/{addendum}/preview', [ContractController::class, 'previewAddendum'])->name('customer.addendums.preview');
    Route::get('/addendums/{addendum}/download', [ContractController::class, 'downloadAddendum'])->name('customer.addendums.download');
    Route::post('/addendums/{addendum}/sign', [ContractController::class, 'signAddendum'])->name('customer.addendums.sign');
    Route::get('/addendums/{addendum}/renew', [ContractController::class, 'renewAddendumForm'])->name('customer.addendums.renew.form');
    Route::post('/addendums/{addendumId}/renew', [ContractController::class, 'renewAddendumProcess'])->name('customer.addendums.renew.process');
});

// Verifikasi publik dokumen via QR (throttle anti-abuse)
Route::middleware('throttle:30,1')
    ->get('/contract/verify/{token}', [PublicContractController::class, 'show'])
    ->name('contract.public.verify');

Route::middleware('throttle:30,1')
    ->get('/addendum/verify/{token}', [PublicContractController::class, 'showAddendum'])
    ->name('addendum.public.verify');



require __DIR__.'/admin.php';
require __DIR__.'/private_office.php';
require __DIR__.'/superadmin.php';
require __DIR__.'/mitrapanel.php';
