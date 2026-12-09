<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Backend\NotarisPanel\DashboardController;
use App\Http\Controllers\Backend\NotarisPanel\OrderController;
use App\Http\Controllers\Backend\NotarisPanel\PayoutController;
use App\Http\Controllers\Backend\NotarisPanel\DocumentController;
use App\Http\Controllers\Backend\NotarisPanel\SettingsController;

Route::middleware(['auth', 'notaris.access'])
    ->prefix('notarispanel')
    ->name('notarispanel.')
    ->group(function () {

        // Dashboard & Analytics
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('/api/chart-data', [DashboardController::class, 'chartData'])
            ->name('chart_data');

        // Orders Management
        Route::get('/orders', [OrderController::class, 'index'])
            ->name('orders.index');
        Route::get('/orders/{id}', [OrderController::class, 'show'])
            ->name('orders.show');
        Route::post('/orders/{id}/start', [OrderController::class, 'startOrder'])
            ->name('orders.start');
        Route::post('/orders/{id}/status', [OrderController::class, 'updateStatus'])
            ->name('orders.update_status');
        Route::post('/orders/{id}/upload-output', [OrderController::class, 'uploadOutput'])
            ->name('orders.upload_output');

        // Secure Document Download & View
        Route::get('/documents/{id}/download', [DocumentController::class, 'download'])
            ->name('documents.download');
        Route::get('/documents/{id}/view', [DocumentController::class, 'view'])
            ->name('documents.view');
        Route::post('/orders/{id}/documents/{docId}/verify', [OrderController::class, 'verifyDocument'])
            ->name('orders.documents.verify');

        // Payouts & Commission Withdrawals
        Route::get('/payouts', [PayoutController::class, 'index'])
            ->name('payouts.index');
        Route::post('/payouts/request', [PayoutController::class, 'store'])
            ->name('payouts.store');

        // Settings
        Route::get('/settings', [SettingsController::class, 'index'])
            ->name('settings.index');
        Route::post('/settings/profile', [SettingsController::class, 'updateProfile'])
            ->name('settings.update_profile');
        Route::post('/settings/bank', [SettingsController::class, 'updateBank'])
            ->name('settings.update_bank');
        Route::post('/settings/password', [SettingsController::class, 'updatePassword'])
            ->name('settings.update_password');
    });
