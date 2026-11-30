<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonationModerationController;
use App\Http\Controllers\Admin\DrawController;
use App\Http\Controllers\Admin\ExternalRaisedController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PrizeController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\DonationStatusController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MercadoPagoWebhookController;
use App\Http\Controllers\Raffle\MyNumbersController;
use App\Http\Controllers\Raffle\PrizeImageController;
use App\Http\Controllers\Raffle\PurchaseController;
use App\Http\Controllers\Raffle\RaffleController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------------
// Ação solidária (página principal)
// ---------------------------------------------------------------------
Route::get('/', [RaffleController::class, 'home'])->name('home');

Route::get('numeros/estado', [RaffleController::class, 'board'])
    ->middleware('throttle:raffle-board')
    ->name('raffle.board');

Route::post('comprar', [PurchaseController::class, 'store'])
    ->middleware('throttle:purchases')
    ->name('raffle.orders.store');

Route::get('compra/{order}', [PurchaseController::class, 'show'])->name('raffle.orders.show');

Route::get('compra/{order}/status', [PurchaseController::class, 'status'])
    ->middleware('throttle:donation-status')
    ->name('raffle.orders.status');

Route::get('meus-numeros', [MyNumbersController::class, 'show'])->name('raffle.my-numbers');
Route::post('meus-numeros', [MyNumbersController::class, 'lookup'])
    ->middleware('throttle:my-numbers')
    ->name('raffle.my-numbers.lookup');

Route::get('premios/{prize}/foto', PrizeImageController::class)->name('raffle.prizes.image');

// ---------------------------------------------------------------------
// Mural de doações (desligado por padrão; liga/desliga no painel)
// ---------------------------------------------------------------------
Route::get('mural', HomeController::class)->name('mural');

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
    Route::get('/', DashboardController::class)->name('dashboard');

    // Ação solidária
    Route::get('compras', [OrderController::class, 'index'])->name('admin.orders.index');

    Route::get('configuracoes', [SettingsController::class, 'edit'])->name('admin.settings.edit');
    Route::put('configuracoes', [SettingsController::class, 'update'])->name('admin.settings.update');

    Route::get('premios', [PrizeController::class, 'index'])->name('admin.prizes.index');
    Route::post('premios', [PrizeController::class, 'store'])->name('admin.prizes.store');
    Route::get('premios/{prize}/editar', [PrizeController::class, 'edit'])->name('admin.prizes.edit');
    Route::put('premios/{prize}', [PrizeController::class, 'update'])->name('admin.prizes.update');
    Route::patch('premios/{prize}/mover', [PrizeController::class, 'move'])->name('admin.prizes.move');
    Route::delete('premios/{prize}', [PrizeController::class, 'destroy'])->name('admin.prizes.destroy');

    Route::get('sorteio', [DrawController::class, 'index'])->name('admin.draws.index');
    Route::post('sorteio/{prize}', [DrawController::class, 'draw'])->name('admin.draws.draw');
    Route::get('sorteio/{prize}', [DrawController::class, 'show'])->name('admin.draws.show');
    Route::delete('sorteio/{prize}', [DrawController::class, 'undo'])->name('admin.draws.undo');

    // Mural de doações (escondido quando desligado nas configurações)
    Route::view('mural', 'admin.mural')->name('admin.mural');
    Route::put('arrecadacao', [ExternalRaisedController::class, 'update'])->name('admin.external-raised.update');

    Route::get('doacoes', [DonationModerationController::class, 'index'])->name('admin.donations.index');
    Route::patch('doacoes/{donation}/ocultar', [DonationModerationController::class, 'hide'])->name('admin.donations.hide');
    Route::patch('doacoes/{donation}/mostrar', [DonationModerationController::class, 'unhide'])->name('admin.donations.unhide');

    require __DIR__.'/settings.php';
});
