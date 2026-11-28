<?php

namespace iEducar\Packages\BuritiSeguranca\Http\Controllers;

use iEducar\Packages\BuritiSeguranca\Services\LoginAuditoriaService;
use iEducar\Packages\BuritiSeguranca\Services\PasskeyService;
use iEducar\Packages\BuritiSeguranca\Services\PoliticaSenhaService;
use iEducar\Packages\BuritiSeguranca\Services\SessaoDispositivoService;
use iEducar\Packages\BuritiSeguranca\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

final class MinhaSegurancaController extends Controller
{
    public function __construct(
        private readonly TotpService $totpService,
        private readonly PasskeyService $passkeyService,
        private readonly SessaoDispositivoService $sessaoService,
        private readonly LoginAuditoriaService $auditoriaService,
        private readonly PoliticaSenhaService $politicaService,
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $userId = (int) $user->getAuthIdentifier();

        if ($userId > 0 && config('seguranca.sessoes.rastrear', true)) {
            try {
                $this->sessaoService->registrarOuAtualizar(
                    $userId,
                    (string) $request->session()->getId(),
                    (string) $request->ip(),
                    (string) ($request->userAgent() ?? 'Unknown'),
                );
            } catch (\Throwable) {
                //
            }
        }

        $politica = $this->politicaService->obterPolitica();
        $mfaData = $this->totpService->obterOuCriarSecret($userId);
        $passkeys = $this->passkeyService->listarCredenciais($userId);
        $sessoes = $this->sessaoService->listarSessoesAtivas($userId);
        $historico = $this->auditoriaService->listarEventos($userId, 30);

        return view('seguranca::minha.index', compact(
            'politica',
            'mfaData',
            'passkeys',
            'sessoes',
            'historico'
        ));
    }

    public function configurarMfa()
    {
        $user = Auth::user();
        $userId = $user->getAuthIdentifier();
        
        $data = $this->totpService->obterOuCriarSecret($userId);
        
        $qrCode = null;
        if (!$data['confirmed']) {
            $qrCode = $this->totpService->gerarQrCodeSvg(
                $userId,
                $data['secret'],
                $user->login ?? $user->email ?? "user{$userId}"
            );
        }

        $recoveryCodes = $data['confirmed'] ? $this->totpService->obterRecoveryCodes($userId) : [];

        return view('seguranca::mfa.configurar', compact('data', 'qrCode', 'recoveryCodes'));
    }

    public function confirmarMfa(Request $request)
    {
        $request->validate([
            'codigo' => 'required|string|size:6',
        ]);

        $userId = Auth::id();
        $confirmado = $this->totpService->confirmar($userId, $request->codigo);

        if (!$confirmado) {
            return back()->withErrors(['codigo' => 'Código inválido. Tente novamente.']);
        }

        // Gerar recovery codes para mostrar
        $recoveryCodes = $this->totpService->gerarNovosRecoveryCodes($userId);

        return view('seguranca::mfa.sucesso', compact('recoveryCodes'));
    }

    public function desativarMfa(Request $request)
    {
        $request->validate([
            'confirmacao' => 'required|accepted',
        ]);

        $userId = Auth::id();
        $this->totpService->desativar($userId);

        return redirect()->route('seguranca.minha.index')
            ->with('ok', 'MFA desativado com sucesso.');
    }

    public function gerarNovosRecoveryCodes(Request $request)
    {
        $userId = Auth::id();
        $recoveryCodes = $this->totpService->gerarNovosRecoveryCodes($userId);

        return view('seguranca::mfa.recovery-codes', compact('recoveryCodes'));
    }
}
