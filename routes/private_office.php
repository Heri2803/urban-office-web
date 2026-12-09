<?php

use App\Http\Controllers\PrivateOfficeLeaseController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'throttle:60,1'])->prefix('private-office')->name('po.')->group(function () {
    Route::get('/', [PrivateOfficeLeaseController::class, 'index'])->name('index');
    Route::get('/create', [PrivateOfficeLeaseController::class, 'form'])->name('create');
    Route::post('/', [PrivateOfficeLeaseController::class, 'store'])->name('store');
    Route::get('/contracts/{contract}', [PrivateOfficeLeaseController::class, 'show'])->name('show');
    Route::get('/addendums/{addendum}', [PrivateOfficeLeaseController::class, 'showAddendum'])->name('addendum.show');
    Route::post('/transactions/{transaction}/issue-contract', [PrivateOfficeLeaseController::class, 'issueLegacy'])->name('issue-legacy');
    Route::get('/transactions/{transaction}/document', [PrivateOfficeLeaseController::class, 'documentFromTransaction'])->name('transaction.document');
    Route::post('/transactions/{transaction}/stamp', [PrivateOfficeLeaseController::class, 'stampFromTransaction'])->name('transaction.stamp');
    Route::post('/transactions/{transaction}/terminate', [PrivateOfficeLeaseController::class, 'terminateFromTransaction'])->name('transaction.terminate');
    Route::post('/transactions/{transaction}/expire', [PrivateOfficeLeaseController::class, 'expireFromTransaction'])->name('transaction.expire');
    Route::post('/transactions/{transaction}/duration', [PrivateOfficeLeaseController::class, 'updateDurationFromTransaction'])->name('transaction.duration');
    Route::get('/contracts/{contract}/renew', [PrivateOfficeLeaseController::class, 'form'])->name('renew');
    Route::post('/contracts/{contract}/renew', [PrivateOfficeLeaseController::class, 'store'])->name('renew.store');
    Route::post('/installments/{installment}/pay', [PrivateOfficeLeaseController::class, 'pay'])->name('pay');
    Route::post('/installments/{installment}/sync', [PrivateOfficeLeaseController::class, 'sync'])->name('sync');
    Route::post('/installments/{installment}/confirm', [PrivateOfficeLeaseController::class, 'confirm'])->name('confirm');
    Route::get('/contracts/{contract}/document', [PrivateOfficeLeaseController::class, 'document'])->name('document');
    Route::post('/contracts/{contract}/sign', [PrivateOfficeLeaseController::class, 'sign'])->name('sign');
    Route::post('/contracts/{contract}/stamp', [PrivateOfficeLeaseController::class, 'stamp'])->name('stamp');
    Route::post('/contracts/{contract}/party-position', [PrivateOfficeLeaseController::class, 'updatePartyPosition'])->name('party-position');
    Route::get('/contracts/{contract}/addendums/{addendum}/document', [PrivateOfficeLeaseController::class, 'document'])->name('addendum.document');
    Route::post('/contracts/{contract}/addendums/{addendum}/sign', [PrivateOfficeLeaseController::class, 'sign'])->name('addendum.sign');
    Route::post('/contracts/{contract}/addendums/{addendum}/stamp', [PrivateOfficeLeaseController::class, 'stamp'])->name('addendum.stamp');
    Route::post('/contracts/{contract}/addendums/{addendum}/party-position', [PrivateOfficeLeaseController::class, 'updatePartyPosition'])->name('addendum.party-position');
    Route::post('/contracts/{contract}/terminate', [PrivateOfficeLeaseController::class, 'terminate'])->name('terminate');
    Route::post('/contracts/{contract}/expire', [PrivateOfficeLeaseController::class, 'expire'])->name('expire');
    Route::post('/contracts/{contract}/duration', [PrivateOfficeLeaseController::class, 'updateDuration'])->name('duration');
});
Route::get('/private-office/verify/{token}', [PrivateOfficeLeaseController::class, 'verify'])->middleware('throttle:30,1')->name('po.verify');
