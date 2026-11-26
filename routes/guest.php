<?php

use iEducar\Packages\BuritiSeguranca\Http\Controllers\MfaChallengeController;
use iEducar\Packages\BuritiSeguranca\Http\Controllers\PasskeyController;
use Illuminate\Support\Facades\Route;

// MFA Challenge (guest/partial auth)
Route::prefix('seguranca/mfa')->name('seguranca.mfa.')->group(function (): void {
    Route::get('/desafio', [MfaChallengeController::class, 'mostrar'])->name('challenge');
    Route::post('/desafio', [MfaChallengeController::class, 'verificar'])->name('challenge.verify');
});

// Passkey login (guest)
Route::prefix('seguranca/passkeys')->name('seguranca.passkeys.')->group(function (): void {
    Route::post('/login/options', [PasskeyController::class, 'loginOptions'])->name('login.options');
    Route::post('/login/verify', [PasskeyController::class, 'loginVerify'])->name('login.verify');
});
