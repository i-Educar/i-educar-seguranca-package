<?php

namespace iEducar\Packages\BuritiSeguranca\Http\Controllers;

use iEducar\Packages\BuritiSeguranca\Services\PasskeyService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

final class PasskeyController extends Controller
{
    public function __construct(
        private readonly PasskeyService $passkeyService,
    ) {}

    public function registerOptions(Request $request)
    {
        $user = Auth::user();
        $userId = $user->getAuthIdentifier();
        $userName = $user->login ?? $user->email ?? "user{$userId}";

        $options = $this->passkeyService->gerarOptionsRegistro($userId, $userName);

        return response()->json($options);
    }

    public function registerVerify(Request $request)
    {
        $request->validate([
            'credential' => 'required|array',
            'alias' => 'nullable|string|max:100',
        ]);

        $userId = Auth::id();
        $sucesso = $this->passkeyService->verificarERegistrar(
            $userId,
            $request->credential,
            $request->alias
        );

        if (!$sucesso) {
            return response()->json(['success' => false, 'message' => 'Falha ao registrar passkey.'], 400);
        }

        return response()->json(['success' => true, 'message' => 'Passkey registrada com sucesso.']);
    }

    public function remover(Request $request, string $credentialId)
    {
        $userId = Auth::id();
        $removido = $this->passkeyService->removerCredencial($userId, $credentialId);

        if (!$removido) {
            return redirect()->back()->withErrors(['error' => 'Passkey não encontrada.']);
        }

        return redirect()->route('seguranca.minha.index')
            ->with('ok', 'Passkey removida com sucesso.');
    }

    public function loginOptions(Request $request)
    {
        if (! $this->passkeyService->passkeysAtivas()) {
            return response()->json(['message' => 'Passkeys desabilitadas.'], 403);
        }

        $request->validate([
            'username' => 'nullable|string|max:120',
        ]);

        $options = $this->passkeyService->gerarOptionsLogin(
            $request->input('username')
        );

        return response()->json($options);
    }

    public function loginVerify(Request $request)
    {
        if (! $this->passkeyService->passkeysAtivas()) {
            return response()->json(['success' => false, 'message' => 'Passkeys desabilitadas.'], 403);
        }

        $request->validate([
            'username' => 'nullable|string|max:120',
            'credential' => 'required|array',
        ]);

        $userId = $this->passkeyService->verificarLogin(
            $request->input('username'),
            $request->input('credential', []),
        );

        if (! $userId) {
            return response()->json(['success' => false, 'message' => 'Falha na autenticação com passkey.'], 401);
        }

        $user = \App\User::find($userId);

        if ($user === null || (method_exists($user, 'isActive') && ! $user->isActive())) {
            return response()->json(['success' => false, 'message' => 'Usuário não encontrado ou inativo.'], 404);
        }

        Auth::login($user, false);
        $request->session()->regenerate();

        $redirect = method_exists($user, 'getHomeRedirect')
            ? (string) $user->getHomeRedirect()
            : url('/painel');

        // Destinos legados (/home, /) quebram com 404 — alinhar ao LoginController.
        if ($redirect === '' || $redirect === '/' || str_ends_with(rtrim($redirect, '/'), '/home')) {
            $redirect = url('/painel');
        }

        return response()->json([
            'success' => true,
            'redirect' => $redirect,
        ]);
    }
}
