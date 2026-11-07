<?php

use App\Http\Controllers\Admin\DonationModerationController;
use App\Http\Controllers\Admin\ExternalRaisedController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\DonationStatusController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MercadoPagoWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('doar', [DonationController::class, 'store'])
    ->middleware('throttle:donations')
    ->name('donations.store');

Route::get('doacao/{donation}', [DonationController::class, 'show'])->name('donations.show');

// Polling da tela do QR
Route::get('doacao/{donation}/status', DonationStatusController::class)
    ->middleware('throttle:donation-status')
    ->name('donations.status');

// Webhook do Mercado Pago (sem CSRF: ver bootstrap/app.php)
Route::post('webhook/mercadopago', MercadoPagoWebhookController::class)
    ->middleware('throttle:webhooks')
    ->name('webhooks.mercadopago');

// Área administrativa: tudo sob /{ADMIN_PATH} (padrão: /painel)
Route::prefix(config('admin.path'))->middleware(['auth'])->group(function () {
    Route::view('/', 'dashboard')->name('dashboard');

    Route::put('arrecadacao', [ExternalRaisedController::class, 'update'])->name('admin.external-raised.update');

    Route::get('doacoes', [DonationModerationController::class, 'index'])->name('admin.donations.index');
    Route::patch('doacoes/{donation}/ocultar', [DonationModerationController::class, 'hide'])->name('admin.donations.hide');
    Route::patch('doacoes/{donation}/mostrar', [DonationModerationController::class, 'unhide'])->name('admin.donations.unhide');

    require __DIR__.'/settings.php';
});
