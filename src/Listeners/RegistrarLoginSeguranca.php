<?php

namespace iEducar\Packages\BuritiSeguranca\Listeners;

use iEducar\Packages\BuritiSeguranca\Services\LoginAuditoriaService;
use iEducar\Packages\BuritiSeguranca\Services\SessaoDispositivoService;
use iEducar\Packages\BuritiSeguranca\Services\TotpService;
use Illuminate\Auth\Events\Login;

/**
 * Registra dispositivo/IP após login efetivo.
 * O challenge MFA é tratado em LoginController::authenticated — aqui não faz logout.
 */
final class RegistrarLoginSeguranca
{
    public function __construct(
        private readonly SessaoDispositivoService $sessaoService,
        private readonly LoginAuditoriaService $auditoriaService,
        private readonly TotpService $totpService,
    ) {}

    public function handle(Login $event): void
    {
        if (! config('seguranca.sessoes.rastrear', true)) {
            return;
        }

        // Ainda no fluxo de desafio MFA — não registra sessão plena.
        if (session()->has('mfa.pending_user_id')) {
            return;
        }

        $userId = (int) $event->user->getAuthIdentifier();
        $request = request();
        $ip = (string) $request->ip();
        $userAgent = (string) ($request->userAgent() ?? 'Unknown');
        $sessionId = (string) session()->getId();

        // Login intermediário antes do challenge (authenticated fará logout).
        if ($this->totpService->mfaAtivo($userId) && ! session()->pull('mfa.just_verified')) {
            return;
        }

        $this->sessaoService->registrarOuAtualizar($userId, $sessionId, $ip, $userAgent);
        $this->auditoriaService->registrar($userId, $ip, $userAgent, 'ok');
    }
}
