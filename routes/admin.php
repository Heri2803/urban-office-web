<?php

use App\Http\Controllers\Backend\Admin\ContractController;
use App\Http\Controllers\Backend\Admin\PromoUsageController;

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Backend\Admin\ServicePhotoController;
use App\Http\Controllers\Admin\BannerPromoController;
use App\Http\Controllers\Backend\Admin\ServiceHighlightController;
use App\Http\Controllers\Backend\Admin\RoomStatusController;
use App\Http\Controllers\Backend\Admin\BannerController;
use App\Http\Controllers\Backend\Admin\RoomAssignController;
use App\Http\Controllers\Backend\Admin\ServiceConfirmationController;
use App\Http\Controllers\Backend\Admin\BookingController;
use App\Http\Controllers\Backend\Admin\AdminSettingsController;
use App\Http\Controllers\Backend\Admin\MessageController;
use App\Http\Controllers\Backend\Admin\ExistingCustomerBookingController;
use App\Http\Controllers\Backend\Admin\AdminServicePriceController;
use App\Http\Controllers\Backend\Admin\InvoiceController;
use App\Http\Controllers\Backend\Admin\VirtualOfficeController;
use App\Http\Controllers\Backend\Admin\SuratController;
use App\Http\Controllers\Backend\Admin\SuratDomisiliController;
use App\Http\Controllers\Backend\Admin\FinanceNotarisController;
use App\Http\Controllers\Backend\Admin\FinanceAffiliateController;
use App\Http\Controllers\Backend\Admin\FinanceServicePriceController;
use App\Http\Controllers\Backend\Admin\BranchAffiliateController;
use App\Http\Controllers\Backend\Admin\FinancialMonitoringController;
use App\Http\Controllers\Backend\Admin\BonusManagementController;
use App\Http\Controllers\Backend\Admin\BonusClaimController;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
Route::get('/dashboard', [BookingController::class, 'index'])->name('dashboard');
Route::get('/dashboard/stats', [BookingController::class, 'getDashboardStats'])->name('dashboard.stats');
Route::get('/dashboard/chart-data', [BookingController::class, 'getChartData'])->name('dashboard.chart-data');

Route::get('/messages', function () {
    return view('layouts.admin.message-page');
})->name('messages');

// ✅ TAMBAHKAN ROUTES MESSAGING DI SINI - SETELAH DASHBOARD, SEBELUM SETTINGS
Route::prefix('/messages')->middleware(['auth'])->group(function () {
    Route::get('/users', [MessageController::class, 'getAllMessageUsers']);
    Route::get('/conversations', [MessageController::class, 'getMessageHistory']);
    Route::post('/broadcast', [MessageController::class, 'broadcastToAll']);
    Route::post('/mark-read', [MessageController::class, 'markAsRead']);
    Route::post('/send/{userId}', [MessageController::class, 'sendToUser']);
    Route::get('/conversation/{userId}', [MessageController::class, 'getConversation']);
    Route::put('/{messageId}/update', [MessageController::class, 'updateMessage']);
    Route::delete('/{messageId}', [MessageController::class, 'deleteMessage']);
    Route::delete('/{messageId}/for-me', [MessageController::class, 'deleteMessageForMe']);
});

// ✅ ADMIN SETTINGS ROUTES
Route::prefix('admin/settings')->name('settings.')->group(function () {
    Route::get('/', [AdminSettingsController::class, 'show'])->name('index');
    Route::put('/profile', [AdminSettingsController::class, 'updateProfile'])->name('profile.update');
    Route::put('/password', [AdminSettingsController::class, 'updatePassword'])->name('password.update');
    Route::post('/avatar', [AdminSettingsController::class, 'updateAvatar'])->name('avatar.update');
    Route::delete('/avatar', [AdminSettingsController::class, 'removeAvatar'])->name('avatar.remove');
});

// ✅ Route utama untuk admin.settings
Route::get('/settings', [AdminSettingsController::class, 'show'])->name('settings');

// ✅ BOOKING ROUTES - TAMBAHKAN EXISTING CUSTOMER PAGE
Route::get('/booking/all', function () {
    return view('layouts.admin.booking-all');
})->name('booking.all');

Route::get('/booking/room-assignment', [RoomAssignController::class, 'index'])->name('booking.room-assignment');

Route::get('/booking/service-confirmation', [ServiceConfirmationController::class, 'index'])->name('booking.service-confirmation');

Route::get('/booking/booking-history', function () {
    return view('layouts.admin.booking-history');
})->name('booking.history');

Route::get('/booking/walk-in-booking', function () {
    return view('layouts.admin.walk-in-booking');
})->name('booking.walk-in-booking');

// ✅ TAMBAHKAN: Existing Customer Booking Page
Route::get('/booking/existing-customer', [ExistingCustomerBookingController::class, 'index'])->name('booking.existing-customer');

// ✅ BOOKING API ROUTES GROUP
Route::prefix('booking')->name('admin.booking.')->group(function () {

    // Room Assignment API
    Route::get('/room-assignment/api/rooms-status', [RoomAssignController::class, 'getRoomsWithStatus'])->name('api.rooms-status');
    Route::get('/room-assignment/api/available-customers', [RoomAssignController::class, 'getAvailableCustomers'])->name('api.available-customers');

    // ✅ EXISTING CUSTOMER API ROUTES - PERBAIKI STRUKTURNYA
    Route::prefix('existing-customer/api')->name('existing-customer.api.')->group(function () {
        Route::get('/search', [ExistingCustomerBookingController::class, 'searchCustomers'])->name('search');
        Route::get('/{userId}/history', [ExistingCustomerBookingController::class, 'getCustomerHistory'])->name('history');
        Route::get('/{userId}/loyalty-discount', [ExistingCustomerBookingController::class, 'calculateLoyaltyDiscount'])->name('loyalty-discount');
        Route::get('/{userId}/stats', [ExistingCustomerBookingController::class, 'getCustomerStats'])->name('stats');
        Route::get('/room-types', [ExistingCustomerBookingController::class, 'getRoomTypes'])->name('room-types');
        Route::post('/create', [ExistingCustomerBookingController::class, 'store'])->name('create');
        Route::get('/services/available', [ExistingCustomerBookingController::class, 'getAvailableServices']);
        Route::get('/services/{type}/packages', [ExistingCustomerBookingController::class, 'getPackages']);
        Route::get('/available-times', [ExistingCustomerBookingController::class, 'getAvailableTimeSlots']);
        Route::get('/facilities', [ExistingCustomerBookingController::class, 'getAvailableFacilities']);
        Route::get('/service-price', [ExistingCustomerBookingController::class, 'getServicePrice']);
        Route::get('/available-rooms', [ExistingCustomerBookingController::class, 'getAvailableRooms']);
        Route::get('/coworking-passes', [ExistingCustomerBookingController::class, 'getCoworkingPasses']);
        Route::get('/virtual-office-packages', [ExistingCustomerBookingController::class, 'getVirtualOfficePackages']);
        Route::get('/event-packages', [ExistingCustomerBookingController::class, 'getEventPackages']);
    });

    // All Bookings API
    Route::prefix('all')->name('all.')->group(function () {
        Route::get('/api/data', [BookingController::class, 'getAllBookings'])->name('api.data');
        Route::get('/api/filter-options', [BookingController::class, 'getFilterOptions'])->name('api.filter-options');
        Route::get('/api/export-pdf', [BookingController::class, 'exportPdf'])->name('api.export-pdf');
    });

    // Service Confirmation API
    Route::prefix('service-confirmation')->name('service-confirmation.')->group(function () {
        Route::post('/{id}/confirm', [ServiceConfirmationController::class, 'confirmBooking'])->name('confirm');
        Route::post('/{id}/cancel', [ServiceConfirmationController::class, 'cancelConfirmation'])->name('cancel');
        Route::get('/api/data', [ServiceConfirmationController::class, 'getBookingData'])->name('api.data');
    });
});

// Rooms
Route::get('/room-manegement', function () {
    $locations = \App\Models\Location::select('id', 'name')->get();
    return view('layouts.admin.room-management', compact('locations'));
})->name('room-management');

// Content Management Routes
Route::get('/service-photos', function () {
    return view('layouts.admin.service-photos');
})->name('content.service-photos');

Route::get('/service-photo/{filename}', [ServicePhotoController::class, 'servePhoto'])
    ->name('service-photos.serve');

// ✅ SERVICE PHOTOS API
Route::prefix('service-photos')->name('service-photos.')->group(function () {
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/rooms', [ServicePhotoController::class, 'getRooms'])->name('rooms');
        Route::get('/locations', [ServicePhotoController::class, 'getLocations'])->name('locations');
        Route::get('/room-types', [ServicePhotoController::class, 'getRoomTypes'])->name('room-types');
        Route::get('/photos', [ServicePhotoController::class, 'index'])->name('photos');
        Route::post('/upload', [ServicePhotoController::class, 'store'])->name('upload');
        Route::post('/bulk-upload', [ServicePhotoController::class, 'bulkUpload'])->name('bulk-upload');
        Route::put('/{servicePhoto}', [ServicePhotoController::class, 'update'])->name('update');
        Route::put('/{servicePhoto}/set-primary', [ServicePhotoController::class, 'setPrimary'])->name('set-primary');
        Route::delete('/{servicePhoto}', [ServicePhotoController::class, 'destroy'])->name('destroy');
    });
});

// ✅ HIGHLIGHTS API
Route::prefix('highlights/api')->name('highlights.api.')->group(function () {
    Route::get('/data', [ServiceHighlightController::class, 'getInitialData'])->name('data');
    Route::post('/reorder', [ServiceHighlightController::class, 'reorder'])->name('reorder');
    Route::post('/{serviceHighlight}/toggle-status', [ServiceHighlightController::class, 'toggleStatus'])->name('toggle-status');
    Route::get('/', [ServiceHighlightController::class, 'index'])->name('index');
    Route::post('/', [ServiceHighlightController::class, 'store'])->name('store');
    Route::get('/{serviceHighlight}', [ServiceHighlightController::class, 'show'])->name('show');
    Route::put('/{serviceHighlight}', [ServiceHighlightController::class, 'update'])->name('update');
    Route::delete('/{serviceHighlight}', [ServiceHighlightController::class, 'destroy'])->name('destroy');
});

// ✅ BANNER PROMO MANAGEMENT
Route::prefix('banners')->name('banners.')->group(function () {
    Route::get('/', [BannerController::class, 'index'])->name('index');
    Route::get('/create', [BannerController::class, 'create'])->name('create');
    Route::post('/', [BannerController::class, 'store'])->name('store');
    Route::get('/{banner}', [BannerController::class, 'show'])->name('show');
    Route::get('/{banner}/edit', [BannerController::class, 'edit'])->name('edit');
    Route::put('/{banner}', [BannerController::class, 'update'])->name('update');
    Route::delete('/{banner}', [BannerController::class, 'destroy'])->name('destroy');

    Route::post('/{banner}/toggle-status', [BannerController::class, 'toggleStatus'])->name('toggle-status');
    Route::get('/api/data', [BannerController::class, 'apiIndex'])->name('api');
    Route::get('/api/categories', [BannerController::class, 'getCategories'])->name('categories');
    Route::get('/api/service-types', [BannerController::class, 'getServiceTypes'])
     ->name('service-types');
    Route::get('/api/locations', [BannerController::class, 'getLocations'])->name('locations');
    Route::get('/api/types', [BannerController::class, 'getPromoTypes'])->name('types');
    Route::get('/api/customers', [BannerController::class, 'getCustomers'])->name('customers');
});

    // ✅ SURAT MASUK MANAGEMENT
Route::prefix('surats')->name('surats.')->group(function () {
        Route::get('/', [SuratController::class, 'index'])->name('index');
        Route::get('/create', [SuratController::class, 'create'])->name('create');
        Route::post('/', [SuratController::class, 'store'])->name('store');
        Route::get('/{surat}', [SuratController::class, 'show'])->name('show');
        Route::get('/{surat}/edit', [SuratController::class, 'edit'])->name('edit');
        Route::put('/{surat}', [SuratController::class, 'update'])->name('update');
        Route::delete('/{surat}', [SuratController::class, 'destroy'])->name('destroy');

        // Additional surat routes
        Route::get('/{surat}/download', [SuratController::class, 'download'])->name('download');
        Route::get('/{surat}/recipients', [SuratController::class, 'recipients'])->name('recipients');
        Route::post('/{surat}/resend/{user}', [SuratController::class, 'resendNotification'])->name('resend');
});

// ============================================
    // ✅ SURAT DOMISILI VIRTUAL OFFICE MANAGEMENT (With Finance Branch Bypass)
    // ============================================
    // ✅ SURAT DOMISILI VIRTUAL OFFICE MANAGEMENT (With Finance Branch Bypass)
    // ============================================
    Route::prefix('surat-domisili')->name('surat-domisili.')->middleware(['finance.bypass'])->group(function () {
        Route::get('/', [SuratDomisiliController::class, 'index'])->name('index');
        Route::get('/api/vo-candidates', [SuratDomisiliController::class, 'getVoCandidates'])->name('api.vo-candidates');
        Route::get('/api/suggested-number', [SuratDomisiliController::class, 'getSuggestedNumber'])->name('api.suggested-number');
        Route::post('/', [SuratDomisiliController::class, 'store'])->name('store');
        Route::get('/{suratDomisili}/download', [SuratDomisiliController::class, 'download'])->name('download');
        Route::delete('/{suratDomisili}', [SuratDomisiliController::class, 'destroy'])->name('destroy');
    });

// ✅ ROOM MANAGEMENT API
Route::prefix('room-management')->group(function () {
    Route::get('unique-rooms', [RoomStatusController::class, 'getUniqueRooms']);
    Route::get('all-status', [RoomStatusController::class, 'getAllRoomsStatus']);
    Route::get('{roomId}/status', [RoomStatusController::class, 'getRoomStatus']);
    Route::get('{roomId}/active-booking', [RoomStatusController::class, 'getActiveBooking']);
    Route::get('{roomId}/todays-booking', [RoomStatusController::class, 'getTodaysBooking']);
    Route::get('{roomId}/next-booking', [RoomStatusController::class, 'getNextBooking']);
    Route::post('{roomId}/check-maintenance-conflicts', [RoomStatusController::class, 'checkMaintenanceConflicts']);
    Route::post('bulk-status', [RoomStatusController::class, 'getBulkRoomStatus']);
    Route::post('rooms', [RoomStatusController::class, 'createRoom']);
    Route::put('rooms/{id}', [RoomStatusController::class, 'updateRoom']);
    Route::delete('rooms/{id}', [RoomStatusController::class, 'deleteRoom']);
    Route::post('rooms/{id}/maintenance', [RoomStatusController::class, 'setMaintenance']);
    Route::get('service-statuses', [RoomStatusController::class, 'getServiceStatuses']);
    Route::post('service-statuses/toggle', [RoomStatusController::class, 'toggleServiceStatus']);
});

Route::get('/highlights', function () {
    return view('layouts.admin.service-highlight');
})->name('content.highlights');

Route::get('/pricing', function () {
    return view('layouts.admin.pricing');
})->middleware('finance')->name('pricing');

Route::prefix('pricing')->name('pricing.')->middleware('finance')->group(function () {

    // ======================
    // DASHBOARD & STATISTICS
    // ======================
    Route::get('/api/dashboard-stats', [AdminServicePriceController::class, 'dashboardStats'])
        ->name('api.dashboard-stats');

    // ======================
    // PRICE VIEWS (READ ONLY)
    // ======================
    // View by service category
    Route::get('/api/default-prices', [AdminServicePriceController::class, 'getDefaultPrices'])
        ->name('api.default-prices');

    Route::get('/api/default-prices/{categorySlug}', [AdminServicePriceController::class, 'getCategoryDefaultPrices'])
        ->name('api.category-default-prices');

    // View by room type (utama untuk admin)
    Route::get('/api/prices-by-roomtype', [AdminServicePriceController::class, 'getPricesByRoomType'])
        ->name('api.prices-by-roomtype');

    Route::get('/api/roomtype/{roomTypeId}/prices', [AdminServicePriceController::class, 'getPricesForRoomType'])
        ->name('api.roomtype-prices');

    // ======================
    // PRICE REQUESTS (CRUD)
    // ======================
    // Submit new request
    Route::post('/api/request', [AdminServicePriceController::class, 'requestDefaultPriceChange'])
        ->name('api.request-price-change');
    Route::put('/api/requests/{id}/update', [AdminServicePriceController::class, 'updateRequest'])
        ->name('pricing.requests.update');
    Route::delete('/api/requests/{id}/delete', [AdminServicePriceController::class, 'deleteRequest'])
        ->name('pricing.requests.delete');

    // View requests
    Route::get('/api/requests/pending', [AdminServicePriceController::class, 'getPendingRequests'])
        ->name('api.pending-requests');

    Route::get('/api/requests/history', [AdminServicePriceController::class, 'getRequestHistory'])
        ->name('api.request-history');

    // Manage requests (khusus superadmin — anti self-approval oleh admin cabang)
    Route::put('/api/requests/{id}/approve', [AdminServicePriceController::class, 'approveRequest'])
        ->middleware('superadmin')
        ->name('api.approve-request');

    Route::put('/api/requests/{id}/reject', [AdminServicePriceController::class, 'rejectRequest'])
        ->middleware('superadmin')
        ->name('api.reject-request');

    Route::delete('/api/requests/{id}/cancel', [AdminServicePriceController::class, 'cancelRequest'])
        ->name('api.cancel-request');

    // ======================
    // ROOM-SPECIFIC PRICES
    // ======================
    Route::post('/api/room-specific', [AdminServicePriceController::class, 'createRoomPrice'])
        ->name('api.create-room-price');

    Route::put('/api/room-specific/{id}', [AdminServicePriceController::class, 'updateRoomPrice'])
        ->name('api.update-room-price');

    Route::delete('/api/room-specific/{id}', [AdminServicePriceController::class, 'deleteRoomPrice'])
        ->name('api.delete-room-price');

    // ======================
    // DROPDOWN DATA (FOR FORMS)
    // ======================
    Route::get('/api/service-categories', [AdminServicePriceController::class, 'getServiceCategories'])
    ->name('api.service-categories');

    Route::get('/api/rooms', function() {
        $rooms = \App\Models\Room::where('status', 'active')->get(['id', 'name']);
        return response()->json([
            'success' => true,
            'data' => $rooms
        ]);
    })->name('api.rooms');

    Route::get('/api/room-types', function() {
        $types = \App\Models\RoomType::where('status', 'active')->get(['id', 'name']);
        return response()->json([
            'success' => true,
            'data' => $types
        ]);
    })->name('api.room-types');


    // ======================
    // BULK OPERATIONS
    // ======================
    Route::post('/api/bulk-update', [AdminServicePriceController::class, 'bulkUpdatePrices'])
        ->name('api.bulk-update');

    Route::post('/api/apply-to-all-rooms', [AdminServicePriceController::class, 'applyToAllRooms'])
        ->name('api.apply-to-all-rooms');
});

// Bonus Management & Claim
    Route::prefix('bonus')->name('bonus.')->group(function () {

        // Halaman UI Bonus Meeting
        Route::get('/page', [BonusManagementController::class, 'page'])->name('page');

        // Bonus Rules CRUD
        Route::prefix('rules')->name('rules.')->group(function () {
            Route::get('/', [BonusManagementController::class, 'index'])->name('index');
            Route::post('/', [BonusManagementController::class, 'store'])->name('store');
            Route::get('/{id}', [BonusManagementController::class, 'show'])->name('show');
            Route::put('/{id}', [BonusManagementController::class, 'update'])->name('update');
            Route::delete('/{id}', [BonusManagementController::class, 'destroy'])->name('destroy');
        });
        
        // Manual Add Bonus
        Route::post('/manual-add', [BonusManagementController::class, 'manualAddBonus'])
            ->name('manual-add');
        
        // Customer Bonus List
        Route::get('/customers/{user_id}', [BonusClaimController::class, 'customerBonuses'])
            ->name('customers.bonuses');

        Route::get('/customers-with-active-bonus', [BonusClaimController::class, 'customersWithActiveBonus'])
            ->name('customers.with-active-bonus');

        // Monitoring (paginasi + filter) & rincian per bulan
        Route::get('/monitoring', [BonusClaimController::class, 'monitoring'])
            ->name('monitoring');
        Route::get('/bonuses/{id}/detail', [BonusClaimController::class, 'bonusMonthlyDetail'])
            ->name('bonuses.detail');
        
        // Available Rooms Check
        Route::get('/rooms/available', [BonusClaimController::class, 'availableRooms'])
            ->name('rooms.available');
        
        // Claim Bonus
        Route::post('/claim', [BonusClaimController::class, 'claim'])
            ->name('claim');
        
        // Claim History
        Route::get('/claims', [BonusClaimController::class, 'index'])
            ->name('claims.index');
        
        // Cancel Claim
        Route::post('/claims/{id}/cancel', [BonusClaimController::class, 'cancel'])
            ->name('claims.cancel');
    });

// ============================================
    // VIRTUAL OFFICE MANAGEMENT
    // ============================================
    Route::prefix('virtual-office')->name('virtual-office.')->group(function () {

    // ✅ Route statis & spesifik HARUS di atas wildcard
    Route::get('/', [VirtualOfficeController::class, 'index'])->name('index');
    Route::get('/export/csv', [VirtualOfficeController::class, 'export'])->name('export');

    // ✅ Route dengan segment tambahan HARUS sebelum /{id}
    Route::get('/{transactionId}/documents', [VirtualOfficeController::class, 'getDocuments'])->name('documents');
    Route::post('/documents/{documentId}/verify', [VirtualOfficeController::class, 'verifyDocument'])->name('documents.verify');
    Route::get('/documents/{documentId}/download', [VirtualOfficeController::class, 'downloadDocument'])->name('documents.download');

    Route::get('/export/pdf', [VirtualOfficeController::class, 'export'])->name('export');
    Route::post('/import', [VirtualOfficeController::class, 'import'])->name('import');
    Route::get('/import/template', [VirtualOfficeController::class, 'downloadTemplate'])->name('import.template');

    // ✅ Wildcard /{id} SELALU paling bawah
    Route::get('/{id}', [VirtualOfficeController::class, 'show'])->name('show');
});

// ============================================
    // ✅ INVOICE MANAGEMENT - TAMBAHKAN DI SINI
    // ============================================
    Route::prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('index');
        Route::get('/create', [InvoiceController::class, 'create'])->name('create');
        Route::post('/', [InvoiceController::class, 'store'])->name('store');
        Route::get('/create-manual', [InvoiceController::class, 'createManual'])->name('create-manual');
        Route::post('/manual', [InvoiceController::class, 'storeManual'])->name('store-manual');
        
        Route::post('/{invoice}/request-settlement', [InvoiceController::class, 'requestSettlement'])->name('request-settlement');
        Route::patch('/{invoice}/representative-position', [InvoiceController::class, 'updateRepresentativePosition'])->name('representative-position');
        Route::patch('/{invoice}/bundling', [InvoiceController::class, 'updatePendingBundling'])->name('bundling.update');
        Route::post('/{invoice}/addon-invoice', [InvoiceController::class, 'storeAddonInvoice'])->name('addon.store');
        Route::post('/{invoice}/contract-preview/request', [InvoiceController::class, 'requestContractPreview'])->name('contract-preview.request');
        Route::post('/{invoice}/contract-preview/decision', [InvoiceController::class, 'decideContractPreview'])->name('contract-preview.decision');
        Route::get('/{invoice}/contract-preview', [InvoiceController::class, 'reviewContractPreview'])->name('contract-preview.show');
        Route::get('/approvals', [InvoiceController::class, 'approvalIndex'])->name('approvals.index');
        Route::post('/approvals/{invoice}/approve', [InvoiceController::class, 'approveSettlement'])->name('approvals.approve');
        Route::post('/approvals/{invoice}/reject', [InvoiceController::class, 'rejectSettlement'])->name('approvals.reject');
        Route::get('/{invoice}/detail', [InvoiceController::class, 'show'])->name('detail');
        
        Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('show');
        Route::get('/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('pdf');
        Route::get('/{invoice}/whatsapp', [InvoiceController::class, 'sendWhatsApp'])->name('whatsapp');
        Route::post('/{invoice}/sync-status', [InvoiceController::class, 'syncStatus'])->name('sync-status');
        Route::put('/{invoice}/status', [InvoiceController::class, 'updateStatus'])->name('update-status');
    });

    // ============================================
    // CONTRACT MANAGEMENT
    // ============================================
    Route::prefix('contracts')->name('contracts.')->group(function () {
        Route::get('/', [ContractController::class, 'index'])
            ->name('index');

        Route::get('/private-office/{contract}', [\App\Http\Controllers\PrivateOfficeLeaseController::class, 'show'])
            ->name('po.show');

        // Generate PDF (dari draft → active), parameter Transaction
        Route::match(['get', 'post'], '/virtual-office/{transaction}/pdf',
            [ContractController::class, 'generateVirtualOfficeContract'])
            ->name('vo.pdf');

        // Download ulang PDF yang sudah ada di storage
        Route::get('/download/{contract}',
            [ContractController::class, 'downloadContract'])
            ->name('download');

        Route::patch('/{contract}/status', [ContractController::class, 'updateStatus'])->name('update-status');
        Route::patch('/{contract}/duration', [ContractController::class, 'updateDuration'])->name('update-duration');

        // E-Materai Routes
        Route::post('/{contract}/upload-ematerai', [ContractController::class, 'uploadEmaterai'])->name('upload-ematerai');
        Route::delete('/{contract}/remove-ematerai', [ContractController::class, 'removeEmaterai'])->name('remove-ematerai');

        // PDF Parser & Parent Contract Linking
        Route::post('/parse-pdf', [ContractController::class, 'parsePdf'])->name('parse-pdf');
        Route::get('/search-parent', [ContractController::class, 'searchParentContract'])->name('search-parent');
        Route::patch('/{contract}/link-parent', [ContractController::class, 'linkParentContract'])->name('link-parent');
        Route::delete('/{contract}/unlink-parent', [ContractController::class, 'unlinkParentContract'])->name('unlink-parent');

        // Addendum Routes
        Route::get('/addendums/{addendum}/download', [ContractController::class, 'downloadAddendum'])->name('addendums.download');
        Route::patch('/addendums/{addendum}/terminate', [ContractController::class, 'terminateAddendum'])->name('addendums.terminate');
    });
    // ============================================
    // ADDENDUM MANAGEMENT (Halaman Terpisah)
    // ============================================
    Route::prefix('addendums')->name('addendums.')->group(function () {
        Route::get('/', [ContractController::class, 'addendumIndex'])->name('index');
        Route::get('/private-office/{addendum}', [\App\Http\Controllers\PrivateOfficeLeaseController::class, 'showAddendum'])->name('po.show');
        Route::get('/{addendum}/download', [ContractController::class, 'downloadAddendum'])->name('download');
        Route::patch('/{addendum}/terminate', [ContractController::class, 'terminateAddendum'])->name('terminate');
        Route::post('/{addendum}/upload-ematerai', [ContractController::class, 'uploadEmateraiAddendum'])->name('upload-ematerai');
        Route::delete('/{addendum}/remove-ematerai', [ContractController::class, 'removeEmateraiAddendum'])->name('remove-ematerai');
    });

    // ============================================
    // PROMO USAGE REPORT
    // ============================================
    Route::prefix('promo-usage')->name('promo-usage.')->group(function () {
        Route::get('/', [PromoUsageController::class, 'index'])->name('index');
        Route::get('/api', [PromoUsageController::class, 'apiIndex'])->name('api');
        Route::get('/stats', [PromoUsageController::class, 'getSummaryStats'])->name('stats');
        Route::get('/export', [PromoUsageController::class, 'exportCsv'])->name('export');
    });

    // ============================================
    // FINANCIAL & DEPOSIT MONITORING
    // ============================================
    Route::prefix('financial-monitoring')->name('financial-monitoring.')->group(function () {
        Route::get('/', [FinancialMonitoringController::class, 'index'])->name('index');
        Route::patch('/deposit/{transaction}', [FinancialMonitoringController::class, 'updateDepositStatus'])->name('deposit.update');
        Route::get('/export/pdf', [FinancialMonitoringController::class, 'exportPdf'])->name('export.pdf');
    });

    // ============================================
    // NOTARIS & KOMISI (KHUSUS FINANCE)
    // ============================================
    Route::prefix('notaris')->name('notaris.')->middleware('finance')->group(function () {
        Route::get('/', [FinanceNotarisController::class, 'index'])->name('index');
        Route::get('/rekanan', [FinanceNotarisController::class, 'rekanan'])->name('rekanan');
        Route::get('/orders', [FinanceNotarisController::class, 'orders'])->name('orders');
        Route::post('/orders/{id}/confirm-payment', [FinanceNotarisController::class, 'confirmPayment'])->name('orders.confirm_payment');
        Route::get('/payouts', [FinanceNotarisController::class, 'payouts'])->name('payouts');
        Route::put('/commission/{id}', [FinanceNotarisController::class, 'updateCommission'])->name('commission.update');
        Route::post('/store', [FinanceNotarisController::class, 'store'])->name('store');
        Route::post('/payout/{id}/approve', [FinanceNotarisController::class, 'approvePayout'])->name('payout.approve');
        Route::post('/payout/{id}/reject', [FinanceNotarisController::class, 'rejectPayout'])->name('payout.reject');

        // Katalog Tarif & Layanan Legalitas (Khusus Finance & Superadmin)
        Route::get('/services', [FinanceNotarisController::class, 'services'])->name('services');
        Route::post('/services', [FinanceNotarisController::class, 'storeService'])->name('services.store');
        Route::put('/services/{id}', [FinanceNotarisController::class, 'updateService'])->name('services.update');
        Route::delete('/services/{id}', [FinanceNotarisController::class, 'destroyService'])->name('services.destroy');
        Route::post('/services/{id}/toggle', [FinanceNotarisController::class, 'toggleService'])->name('services.toggle');
    });

    // ============================================
    // AFFILIATE MANAGEMENT (Finance Master Rules & Payouts - Khusus Role Finance)
    // ============================================
    Route::prefix('finance/affiliates')->name('finance.affiliate.')->middleware(['finance'])->group(function () {
        Route::get('/rules', [FinanceAffiliateController::class, 'rulesIndex'])->name('rules');
        Route::post('/rules', [FinanceAffiliateController::class, 'storeRule'])->name('rules.store');
        Route::put('/rules/{id}', [FinanceAffiliateController::class, 'updateRule'])->name('rules.update');
        Route::post('/rules/{id}/toggle', [FinanceAffiliateController::class, 'toggleRule'])->name('rules.toggle');
        Route::delete('/rules/{id}', [FinanceAffiliateController::class, 'destroyRule'])->name('rules.destroy');

        Route::get('/payouts', [FinanceAffiliateController::class, 'payoutIndex'])->name('payouts');
        Route::post('/payouts/process', [FinanceAffiliateController::class, 'processPayout'])->name('payouts.process');
        Route::get('/payouts/{id}/proof', [FinanceAffiliateController::class, 'downloadProof'])->name('payouts.proof');
    });

    // ============================================
    // SETUP HARGA LAYANAN (MASTER TARIF - KHUSUS ROLE FINANCE)
    // ============================================
    Route::prefix('finance/service-prices')->name('finance.service-prices.')->middleware(['finance'])->group(function () {
        Route::get('/', [FinanceServicePriceController::class, 'index'])->name('index');
        Route::post('/', [FinanceServicePriceController::class, 'store'])->name('store');
        Route::put('/{id}', [FinanceServicePriceController::class, 'update'])->name('update');
        Route::delete('/{id}', [FinanceServicePriceController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/restore', [FinanceServicePriceController::class, 'restore'])->name('restore');
    });

    // ============================================
    // AFFILIATE MONITORING (Branch Admin - Scoped by Location)
    // ============================================
    Route::prefix('affiliates')->name('affiliates.')->group(function () {
        Route::get('/monitoring', [BranchAffiliateController::class, 'index'])->name('monitoring');
    });

    // ============================================
    // CAFE & F&B MANAGEMENT (Admin Cabang & Finance Bypass)
    // ============================================
    Route::prefix('cafe-menu')->name('cafe-menu.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'store'])->name('store');
        Route::post('/ingredients', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'storeIngredient'])->name('ingredients.store');
        Route::put('/ingredients/{id}', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'updateIngredient'])->name('ingredients.update');
        Route::post('/purchases', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'storePurchase'])->name('purchases.store');
        Route::put('/purchases/{id}', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'updatePurchaseCost'])->name('purchases.update');
        Route::post('/stocks/adjust', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'adjustStock'])->name('stocks.adjust');
        Route::post('/orders/manual', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'storeManualOrder'])->name('orders.manual');
        Route::get('/orders/{id}/receipt', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'receiptPdf'])->name('orders.receipt');
        Route::post('/orders/{id}/kitchen-status', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'updateKitchenStatus'])->name('orders.kitchen-status');
        Route::post('/branch/{locationId}/toggle-cafe', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'toggleBranchCafe'])->name('toggle-branch-cafe');
        Route::post('/{id}/recipes', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'syncRecipes'])->name('recipes.sync');
        Route::post('/{id}/toggle-availability', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'toggleAvailability'])->name('toggle-availability');
        Route::put('/{id}', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Backend\Admin\AdminCafeMenuController::class, 'destroy'])->name('destroy');
    });

    // CAFE DRINK VOUCHER MANAGEMENT & CLAIM
    Route::prefix('cafe-vouchers')->name('cafe-vouchers.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'page'])->name('page');
        Route::post('/monthly-limit', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'updateMonthlyLimit'])->name('monthly-limit');
        Route::post('/sync-active-tenants', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'syncActiveTenants'])->name('sync-active-tenants');
        Route::get('/rules', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'rulesIndex'])->name('rules.index');
        Route::post('/rules', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'storeRule'])->name('rules.store');
        Route::put('/rules/{id}', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'updateRule'])->name('rules.update');
        Route::post('/rules/{id}/toggle', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'toggleRule'])->name('rules.toggle');
        Route::delete('/rules/{id}', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'destroyRule'])->name('rules.destroy');
        Route::get('/search-customers', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'searchCustomers'])->name('search-customers');
        Route::post('/manual-add', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'manualAdd'])->name('manual-add');
        Route::get('/customers-active', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'customersWithActiveVoucher'])->name('customers-active');
        Route::get('/customers/{userId}', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'customerVouchers'])->name('customers.vouchers');
        Route::get('/claim-options', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'claimOptions'])->name('claim-options');
        Route::post('/claim', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'claim'])->name('claim');
        Route::get('/monitoring', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'monitoring'])->name('monitoring');
        Route::get('/vouchers/{id}/detail', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'voucherDetail'])->name('vouchers.detail');
        Route::post('/claims/{id}/cancel', [\App\Http\Controllers\Backend\Admin\AdminCafeVoucherController::class, 'cancelClaim'])->name('claims.cancel');
    });

    // Dashboard API routes
    Route::get('/dashboard/transactions', [BookingController::class, 'getTransactions'])->name('dashboard.transactions');
    Route::get('/dashboard/chart-data', [BookingController::class, 'getChartData'])->name('dashboard.chart-data');

});

