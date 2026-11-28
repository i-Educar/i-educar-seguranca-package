<?php

namespace iEducar\Packages\BuritiSeguranca\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use iEducar\Packages\BuritiSeguranca\Support\MfaAmbiente;
use Symfony\Component\HttpFoundation\Response;

/**
 * Com MFA pendente, só libera as rotas de desafio / passkey login.
 */
final class ExigeMfaSePendente
{
    public function handle(Request $request, Closure $next): Response
    {
        if (MfaAmbiente::desativadoAqui($request)) {
            if (session()->has('mfa.pending_user_id')) {
                session()->forget('mfa.pending_user_id');
            }

            return $next($request);
        }

        if (! session()->has('mfa.pending_user_id')) {
            return $next($request);
        }

        $path = trim($request->path(), '/');
        $liberados = [
            'seguranca/mfa/desafio',
            'seguranca/passkeys/login/options',
            'seguranca/passkeys/login/verify',
            'logout',
        ];

        foreach ($liberados as $prefixo) {
            if ($path === $prefixo || str_starts_with($path, $prefixo.'/')) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Confirme o MFA para continuar.'], 403);
        }

        return redirect()->route('seguranca.mfa.challenge');
    }
}
