<?php

use iEducar\Packages\BuritiSeguranca\Http\Controllers\HubController;
use iEducar\Packages\BuritiSeguranca\Http\Controllers\MinhaSegurancaController;
use iEducar\Packages\BuritiSeguranca\Http\Controllers\PasskeyController;
use iEducar\Packages\BuritiSeguranca\Http\Controllers\SessaoController;
use iEducar\Packages\BuritiSeguranca\Http\Controllers\UsuariosAdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('seguranca')->name('seguranca.')->group(function (): void {
    Route::get('/', [HubController::class, 'index'])->name('hub');
    Route::get('/politicas', [HubController::class, 'politicas'])->name('hub.politicas');
    Route::post('/politicas', [HubController::class, 'salvarPoliticas'])->name('hub.politicas.salvar');
    Route::get('/configuracoes', [HubController::class, 'configuracoes'])->name('hub.configuracoes');
    Route::post('/configuracoes', [HubController::class, 'salvarConfiguracoes'])->name('hub.configuracoes.salvar');

    Route::prefix('usuarios')->name('usuarios.')->group(function (): void {
        Route::get('/', [UsuariosAdminController::class, 'index'])->name('index');
        Route::get('/{id}', [UsuariosAdminController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}/suspender', [UsuariosAdminController::class, 'suspender'])->whereNumber('id')->name('suspender');
        Route::post('/{id}/reativar', [UsuariosAdminController::class, 'reativar'])->whereNumber('id')->name('reativar');
        Route::post('/{id}/revogar-acessos', [UsuariosAdminController::class, 'revogarAcessos'])->whereNumber('id')->name('revogar-acessos');
        Route::post('/{id}/forcar-logout', [UsuariosAdminController::class, 'forcarLogout'])->whereNumber('id')->name('forcar-logout');
        Route::post('/{id}/resetar-fatores', [UsuariosAdminController::class, 'resetarFatores'])->whereNumber('id')->name('resetar-fatores');
        Route::post('/{id}/tokens/{tokenId}/revogar', [UsuariosAdminController::class, 'revogarToken'])
            ->whereNumber(['id', 'tokenId'])
            ->name('revogar-token');
    });
});

Route::prefix('seguranca/minha')->name('seguranca.minha.')->group(function (): void {
    Route::get('/', [MinhaSegurancaController::class, 'index'])->name('index');
    Route::get('/mfa', [MinhaSegurancaController::class, 'configurarMfa'])->name('mfa');
    Route::post('/mfa/confirmar', [MinhaSegurancaController::class, 'confirmarMfa'])->name('mfa.confirmar');
    Route::post('/mfa/desativar', [MinhaSegurancaController::class, 'desativarMfa'])->name('mfa.desativar');
    Route::post('/mfa/recovery-codes', [MinhaSegurancaController::class, 'gerarNovosRecoveryCodes'])->name('mfa.recovery');
});

Route::prefix('seguranca/passkeys')->name('seguranca.passkeys.')->group(function (): void {
    Route::post('/register/options', [PasskeyController::class, 'registerOptions'])->name('register.options');
    Route::post('/register/verify', [PasskeyController::class, 'registerVerify'])->name('register.verify');
    Route::delete('/{credentialId}', [PasskeyController::class, 'remover'])->name('remover');
});

Route::prefix('seguranca/sessoes')->name('seguranca.sessoes.')->group(function (): void {
    Route::get('/', [SessaoController::class, 'listar'])->name('listar');
    Route::post('/revogar-outras', [SessaoController::class, 'revogarOutras'])->name('revogar-outras');
    Route::post('/{sessaoId}/revogar', [SessaoController::class, 'revogar'])->whereNumber('sessaoId')->name('revogar');
});
