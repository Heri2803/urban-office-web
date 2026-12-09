<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Backend\Superadmin\DashboardController;
use App\Http\Controllers\Backend\Superadmin\BranchController;
use App\Http\Controllers\Backend\Superadmin\UserController;
use App\Http\Controllers\Backend\Superadmin\BookingController;
use App\Http\Controllers\Backend\Superadmin\RoomController;
use App\Http\Controllers\Backend\Superadmin\ReportController;
use App\Http\Controllers\Backend\Superadmin\PricingApprovalController;
use App\Http\Controllers\Backend\Superadmin\PricingOverrideController;
use App\Http\Controllers\Backend\Superadmin\MitraController;
use App\Http\Controllers\Backend\Superadmin\NotarisController;
use App\Http\Controllers\Backend\Superadmin\ServicePhotoController;

// ====================================================
// SUPERADMIN ROUTES - SEMUA DILINDUNGI MIDDLEWARE
// ====================================================
Route::prefix('superadmin')
    ->middleware(['auth', 'superadmin']) // ✅ MIDDLEWARE APPLIED
    ->name('superadmin.')
    ->group(function () {
    
    // ================================================
    // NOTARIS & LEGAL SERVICES MANAGEMENT
    // ================================================
    Route::get('/notaris/all', [NotarisController::class, 'index'])->name('notaris.all');
    Route::post('/notaris', [NotarisController::class, 'store'])->name('notaris.store');
    Route::put('/notaris/{id}', [NotarisController::class, 'update'])->name('notaris.update');
    Route::post('/notaris/{id}/status', [NotarisController::class, 'updateStatus'])->name('notaris.status');
    Route::get('/notaris/requests', [NotarisController::class, 'requests'])->name('notaris.requests');
    Route::post('/notaris/requests/{id}/confirm-payment', [NotarisController::class, 'confirmPayment'])->name('notaris.requests.confirm_payment');
    Route::post('/notaris/requests/{id}/reassign', [NotarisController::class, 'reassign'])->name('notaris.requests.reassign');
    Route::post('/notaris/requests/{id}/cancel-refund', [NotarisController::class, 'cancelAndRefund'])->name('notaris.requests.cancel_refund');
    Route::get('/notaris/payouts', [NotarisController::class, 'payouts'])->name('notaris.payouts');
    Route::post('/notaris/payouts/{id}/paid', [NotarisController::class, 'markPayoutPaid'])->name('notaris.payouts.mark_paid');

    // Katalog Layanan Notaris (CRUD)
    Route::get('/notaris/services', [NotarisController::class, 'services'])->name('notaris.services');
    Route::post('/notaris/services', [NotarisController::class, 'storeService'])->name('notaris.services.store');
    Route::put('/notaris/services/{id}', [NotarisController::class, 'updateService'])->name('notaris.services.update');
    Route::delete('/notaris/services/{id}', [NotarisController::class, 'destroyService'])->name('notaris.services.destroy');
    Route::post('/notaris/services/{id}/toggle', [NotarisController::class, 'toggleService'])->name('notaris.services.toggle');
    
    // ================================================
    // DASHBOARD, MANUAL BOOK GUIDE & LOGOUT
    // ================================================
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/guide', function () {
        return view('layouts.superadmin.guide');
    })->name('guide');
    Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'logout'])->name('logout');
    
    // ================================================
    // MITRA MANAGEMENT
    // ================================================
    Route::get('/mitra/all', [MitraController::class, 'index'])->name('mitra.all');
    Route::post('/mitra', [MitraController::class, 'store'])->name('mitra.store');
    Route::put('/mitra/{mitra}', [MitraController::class, 'update'])->name('mitra.update');
    Route::post('/mitra/{mitra}/toggle', [MitraController::class, 'toggleStatus'])->name('mitra.toggle');
    Route::delete('/mitra/{mitra}', [MitraController::class, 'destroy'])->name('mitra.destroy');
    
    Route::get('/mitra/payouts', [MitraController::class, 'payouts'])->name('mitra.payouts');
    Route::post('/mitra/payouts/{id}/paid', [MitraController::class, 'markPayoutPaid'])->name('mitra.payouts.mark_paid');
    Route::post('/mitra/payouts/{id}/reject', [MitraController::class, 'rejectPayout'])->name('mitra.payouts.reject');
    Route::get('/mitra/revenue-mitra', [MitraController::class, 'revenueShare'])->name('mitra.revenue-mitra');
    
    // ================================================
    // BRANCH MANAGEMENT
    // ================================================
    Route::get('/branches/all', [BranchController::class, 'index'])->name('branches.all');
    Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
    Route::put('/branches/{location}', [BranchController::class, 'update'])->name('branches.update');
    Route::post('/branches/{location}/toggle', [BranchController::class, 'toggleStatus'])->name('branches.toggle');
    Route::delete('/branches/{location}', [BranchController::class, 'destroy'])->name('branches.destroy');
    
    Route::get('/branches/settings', function () {
        return view('layouts.superadmin.branches-settings');
    })->name('branches.settings');
    
    // ================================================
    // USER MANAGEMENT
    // ================================================
    Route::get('/users', function () {
        return view('superadmin.users');
    })->name('users');
    
    Route::get('/user-management/user-manage-all', [UserController::class, 'index'])->name('user-management.user-manage-all');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::post('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');
    
    Route::get('/user-management/user-activitylog-manage', function () {
        return view('layouts.superadmin.user-activitylog-manage');
    })->name('user-management.user-activitylog-manage');
    
    // ================================================
    // BOOKING MANAGEMENT
    // ================================================
    Route::get('/booking/reports', [BookingController::class, 'reports'])->name('booking.reports');
    Route::get('/booking/reports/export', [BookingController::class, 'exportReport'])->name('booking.reports.export');
    
    Route::get('/booking/all', [BookingController::class, 'index'])->name('booking.all');
    Route::get('/booking/statistics', [BookingController::class, 'statistics'])->name('booking.statistics');
    
    // ================================================
    // ROOM MANAGEMENT
    // ================================================
    Route::get('/room-management/all', [RoomController::class, 'index'])->name('room-management.all');
    Route::get('/room-management/statistics', [RoomController::class, 'statistics'])->name('room-management.statistics');
    
    // ================================================
    // CONTENT MANAGEMENT
    // ================================================
    Route::get('/content-management/photos', [ServicePhotoController::class, 'index'])->name('content-management.photos');
    Route::post('/content-management/photos/upload', [ServicePhotoController::class, 'store'])->name('content-management.photos.store');
    Route::post('/content-management/photos/{id}/primary', [ServicePhotoController::class, 'setPrimary'])->name('content-management.photos.primary');
    Route::delete('/content-management/photos/{id}', [ServicePhotoController::class, 'destroy'])->name('content-management.photos.destroy');
    
    Route::get('/content-management/banner', function () {
        return view('layouts.superadmin.content-banner');
    })->name('content-management.banner');
    
    Route::get('/content-management/highlight', function () {
        return view('layouts.superadmin.content-highlight');
    })->name('content-management.highlight');
    
    // ================================================
    // PRICING MANAGEMENT
    // ================================================
    Route::get('/pricing-management/master', function () {
        return view('layouts.superadmin.pricing-master');
    })->name('pricing-management.master');
    
    Route::get('/pricing-management/branch', function () {
        return view('layouts.superadmin.pricing-branch');
    })->name('pricing-management.branch');
    
    // ⭐ Halaman BARU: Pricing Approval
    Route::get('/pricing-management/approval', function () {
        return view('layouts.superadmin.pricing-approval');
    })->name('pricing-management.approval');
    
    // ================================================
    // VOUCHER & PROMO
    // ================================================
    Route::get('/voucher-promo/create', function () {
        return view('layouts.superadmin.voucher-promo-create');
    })->name('voucher-promo.create');
    
    Route::get('/voucher-promo/active', function () {
        return view('layouts.superadmin.voucher-promo-active');
    })->name('voucher-promo.active');
    
    Route::get('/voucher-promo/usage', function () {
        return view('layouts.superadmin.voucher-promo-usage');
    })->name('voucher-promo.usage');
    
    // ================================================
    // REPORTS
    // ================================================
    Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
    Route::get('/reports/revenue/export', [ReportController::class, 'exportRevenue'])->name('reports.revenue.export');
    Route::get('/reports/occupancy', [ReportController::class, 'occupancy'])->name('reports.occupancy');
    Route::get('/reports/occupancy/export', [ReportController::class, 'exportOccupancy'])->name('reports.occupancy.export');
    
    // ================================================
    // APPROVAL (GENERAL)
    // ================================================
    Route::get('/approval/pending', function () {
        return view('layouts.superadmin.approval-pending');
    })->name('approval.pending');
    
    // ================================================
    // PROFILE
    // ================================================
    Route::get('/profile', function () {
        return view('superadmin.profile');
    })->name('profile');
    
    // ================================================
    // API ROUTES untuk Alpine.js/Fetch
    // Semua route di bawah ini return JSON (harus auth + superadmin)
    // ================================================
    Route::prefix('api')->name('api.')->group(function () {
        
        // ⭐ PRICING APPROVAL API ROUTES
        Route::prefix('pricing')->name('pricing.')->group(function () {
            // Endpoint untuk semua request dengan filter status
            Route::get('/requests', [PricingApprovalController::class, 'getRequestsByStatus'])
                ->name('requests.by-status');
                
            // GET: /superadmin/api/pricing/pending
            Route::get('/pending', [PricingApprovalController::class, 'getPendingRequests'])
                ->name('pending');
            
            // POST: /superadmin/api/pricing/{id}/approve
            Route::post('/{id}/approve', [PricingApprovalController::class, 'approveRequest'])
                ->name('approve');
            
            // POST: /superadmin/api/pricing/{id}/reject
            Route::post('/{id}/reject', [PricingApprovalController::class, 'rejectRequest'])
                ->name('reject');
            
            // GET: /superadmin/api/pricing/{id}/details
            Route::get('/{id}/details', [PricingApprovalController::class, 'getRequestDetails'])
                ->name('details');

            Route::get('/filter-options', [PricingApprovalController::class, 'getFilterOptions']);
        });

        Route::prefix('generate')->name('generate.')->group(function () {
                    // GET: /superadmin/api/pricing/generate/form-data
                    Route::get('/form-data', [pricingOverrideController::class, 'getFormData'])
                        ->name('form-data');
                    
                    // POST: /superadmin/api/pricing/generate/submit
                    Route::post('/submit', [pricingOverrideController::class, 'submitRequest'])
                        ->name('submit');

                    Route::put('/{id}/edit', [PricingOverrideController::class, 'editActivePrice'])
                        ->name('edit');
                    
                    // GET: /superadmin/api/pricing/generate/my-requests
                    Route::get('/my-requests', [pricingOverrideController::class, 'getMyRequests'])
                        ->name('my-requests');
                    
                    Route::delete('/{id}/soft-delete', [PricingOverrideController::class, 'softDeletePrice'])
                        ->name('soft-delete');
                        
                    Route::post('/{id}/restore', [PricingOverrideController::class, 'restorePrice'])
                        ->name('restore');
                        
                    Route::post('/{id}/force-delete', [PricingOverrideController::class, 'forceDeletePrice'])
                        ->name('force-delete');
                        
                    Route::get('/trash', [PricingOverrideController::class, 'getTrash'])
                        ->name('trash.index');

            });
        
        // NOTE: Bisa tambah API routes lainnya di sini nanti
        // Route::prefix('booking')->name('booking.')->group(function () { ... });
        // Route::prefix('reports')->name('reports.')->group(function () { ... });
    });
});