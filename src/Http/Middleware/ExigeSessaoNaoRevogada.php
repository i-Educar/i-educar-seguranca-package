<?php

namespace iEducar\Packages\BuritiSeguranca\Http\Middleware;

use Closure;
use iEducar\Packages\BuritiSeguranca\Services\SessaoDispositivoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * 1) Se a sessão atual foi revogada em seguranca.sessao_dispositivo → logout.
 * 2) Garante que o dispositivo atual continue listado (heartbeat / re-registro).
 */
final class ExigeSessaoNaoRevogada
{
    /** @var list<string> */
    private const IGNORAR_PREFIXOS = [
        'login',
        'logout',
        'password',
        'seguranca/mfa',
        'seguranca/passkey',
        'livewire',
        'sanctum',
    ];

    public function __construct(
        private readonly SessaoDispositivoService $sessoes,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('seguranca.sessoes.rastrear', true)) {
            return $next($request);
        }

        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        $path = trim($request->path(), '/');
        if ($this->deveIgnorar($path)) {
            return $next($request);
        }

        $userId = (int) $user->getAuthIdentifier();
        $sessionId = (string) $request->session()->getId();
        if ($userId <= 0 || $sessionId === '') {
            return $next($request);
        }

        try {
            $row = DB::table('seguranca.sessao_dispositivo')
                ->where('ref_cod_usuario', $userId)
                ->where('session_id', $sessionId)
                ->first();
        } catch (\Throwable) {
            return $next($request);
        }

        if ($row !== null && $row->revoked_at !== null) {
            return $this->forcarLogout($request, 'Esta sessão foi encerrada. Faça login novamente.');
        }

        // Sem linha ativa: re-registra para a lista não ficar vazia com o usuário logado.
        try {
            $this->sessoes->registrarOuAtualizar(
                $userId,
                $sessionId,
                (string) $request->ip(),
                (string) ($request->userAgent() ?? 'Unknown'),
            );
        } catch (\Throwable) {
            // schema / driver
        }

        return $next($request);
    }

    private function forcarLogout(Request $request, string $mensagem): Response
    {
        Auth::logout();
        try {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        } catch (\Throwable) {
            //
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $mensagem], 401);
        }

        return redirect()->guest(url('/login'))->with('erro', $mensagem);
    }

    private function deveIgnorar(string $path): bool
    {
        foreach (self::IGNORAR_PREFIXOS as $prefixo) {
            if ($path === $prefixo || str_starts_with($path, $prefixo.'/')) {
                return true;
            }
        }

        return false;
    }
}
