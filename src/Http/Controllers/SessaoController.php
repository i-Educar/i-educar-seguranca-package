<?php

namespace iEducar\Packages\BuritiSeguranca\Http\Controllers;

use iEducar\Packages\BuritiSeguranca\Services\SessaoDispositivoService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

final class SessaoController extends Controller
{
    public function __construct(
        private readonly SessaoDispositivoService $sessaoService,
    ) {}

    public function listar(Request $request)
    {
        $userId = (int) Auth::id();
        // Garante a sessão corrente na lista (antes do middleware ou se rastreio falhou no login).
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

        $sessoes = $this->sessaoService->listarSessoesAtivas($userId);

        return view('seguranca::sessoes.listar', compact('sessoes'));
    }

    public function revogar(Request $request, int $sessaoId)
    {
        $userId = (int) Auth::id();
        $revogado = $this->sessaoService->revogarSessao($userId, $sessaoId);

        if ($revogado === false) {
            return redirect()->back()->withErrors(['error' => 'Sessão não encontrada.']);
        }

        if ($revogado === 'atual') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->guest(url('/login'))
                ->with('erro', 'Sessão encerrada. Faça login novamente.');
        }

        return redirect()->route('seguranca.sessoes.listar')
            ->with('ok', 'Sessão encerrada com sucesso.');
    }

    public function revogarOutras(Request $request)
    {
        $userId = Auth::id();
        $sessaoAtual = session()->getId();

        $count = $this->sessaoService->revogarOutrasSessoes($userId, $sessaoAtual);

        return redirect()->route('seguranca.sessoes.listar')
            ->with('ok', "{$count} sessão(ões) encerrada(s) com sucesso.");
    }
}
