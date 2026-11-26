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

    public function listar()
    {
        $userId = Auth::id();
        $sessoes = $this->sessaoService->listarSessoesAtivas($userId);

        return view('seguranca::sessoes.listar', compact('sessoes'));
    }

    public function revogar(Request $request, int $sessaoId)
    {
        $userId = Auth::id();
        $revogado = $this->sessaoService->revogarSessao($userId, $sessaoId);

        if (!$revogado) {
            return redirect()->back()->withErrors(['error' => 'Sessão não encontrada.']);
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
