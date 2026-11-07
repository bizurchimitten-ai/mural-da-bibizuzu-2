<?php

use Illuminate\Support\Facades\Route;

// Incluído dentro do grupo do painel em routes/web.php (já protegido por 'auth').
Route::redirect('settings', 'settings/profile');

Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');
Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');

Route::livewire('settings/security', 'pages::settings.security')
    ->middleware(['password.confirm'])
    ->name('security.edit');
