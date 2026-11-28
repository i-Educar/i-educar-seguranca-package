<?php

namespace iEducar\Packages\BuritiSeguranca\Support;

use Illuminate\Http\Request;

/**
 * Em localhost / APP_ENV=local o desafio MFA não deve bloquear o fluxo de desenvolvimento.
 */
final class MfaAmbiente
{
    public static function desativadoAqui(?Request $request = null): bool
    {
        if (! (bool) config('seguranca.mfa.desativar_localhost', true)) {
            return false;
        }

        if (app()->environment('local', 'testing')) {
            return true;
        }

        $req = $request ?? (app()->bound('request') ? request() : null);
        $host = strtolower(trim((string) ($req?->getHost() ?? '')));
        if ($host === '') {
            return false;
        }

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local');
    }
}
