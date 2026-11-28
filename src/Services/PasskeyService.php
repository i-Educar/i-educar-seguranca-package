<?php

namespace iEducar\Packages\BuritiSeguranca\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PasskeyService
{
    public function gerarOptionsRegistro(int $userId, string $userName): array
    {
        $challenge = Str::random(32);
        $rpName = config('seguranca.passkeys.rp_name', 'i-Educar');
        $rpId = config('seguranca.passkeys.rp_id') ?? request()->getHost();

        // Armazenar challenge no cache por 5 minutos
        Cache::put("passkey_challenge_{$userId}", $challenge, 300);

        return [
            'challenge' => base64_encode($challenge),
            'rp' => [
                'name' => $rpName,
                'id' => $rpId,
            ],
            'user' => [
                'id' => base64_encode((string) $userId),
                'name' => $userName,
                'displayName' => $userName,
            ],
            'pubKeyCredParams' => [
                ['type' => 'public-key', 'alg' => -7],  // ES256
                ['type' => 'public-key', 'alg' => -257], // RS256
            ],
            'timeout' => config('seguranca.passkeys.timeout', 60000),
            'authenticatorSelection' => [
                'authenticatorAttachment' => 'platform',
                'requireResidentKey' => false,
                'userVerification' => 'preferred',
            ],
            'attestation' => 'none',
        ];
    }

    public function verificarERegistrar(int $userId, array $credentialData, ?string $alias = null): bool
    {
        // Validação básica do challenge
        $challenge = Cache::get("passkey_challenge_{$userId}");
        
        if (!$challenge) {
            return false;
        }

        // Remover challenge usado
        Cache::forget("passkey_challenge_{$userId}");

        // Armazenar credential (implementação simplificada)
        $credentialId = $credentialData['id'] ?? Str::random(32);
        $publicKey = $credentialData['publicKey'] ?? json_encode($credentialData);

        DB::table('seguranca.webauthn_credential')->insert([
            'id' => Str::uuid(),
            'ref_cod_usuario' => $userId,
            'credential_id' => $credentialId,
            'public_key' => $publicKey,
            'user_handle' => base64_encode((string) $userId),
            'transports' => json_encode($credentialData['transports'] ?? []),
            'aaguid' => $credentialData['aaguid'] ?? null,
            'alias' => $alias,
            'created_at' => now(),
        ]);

        return true;
    }

    public function listarCredenciais(int $userId): array
    {
        return DB::table('seguranca.webauthn_credential')
            ->where('ref_cod_usuario', $userId)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'alias' => $c->alias ?? 'Dispositivo sem nome',
                'created_at' => $c->created_at,
                'last_used_at' => $c->last_used_at,
            ])
            ->toArray();
    }

    public function removerCredencial(int $userId, string $credentialUuid): bool
    {
        return DB::table('seguranca.webauthn_credential')
            ->where('id', $credentialUuid)
            ->where('ref_cod_usuario', $userId)
            ->delete() > 0;
    }

    public function atualizarUltimoUso(string $credentialId): void
    {
        DB::table('seguranca.webauthn_credential')
            ->where('credential_id', $credentialId)
            ->update(['last_used_at' => now()]);
    }

    public function gerarOptionsLogin(?string $userName = null): array
    {
        $userName = trim((string) $userName);
        $challenge = Str::random(32);
        $rpId = config('seguranca.passkeys.rp_id') ?? request()->getHost();
        $chave = $userName !== '' ? $userName : '_discoverable_';

        Cache::put("passkey_login_challenge_{$chave}", $challenge, 300);
        if ($userName !== '') {
            // Também aceita verify sem matrícula (credencial discoverable).
            Cache::put('passkey_login_challenge__discoverable_', $challenge, 300);
        }

        $allow = [];
        $userId = $userName !== '' ? $this->resolverUserIdPorMatricula($userName) : null;
        if ($userId !== null) {
            $rows = DB::table('seguranca.webauthn_credential')
                ->where('ref_cod_usuario', $userId)
                ->get(['credential_id', 'transports']);
            foreach ($rows as $row) {
                $id = (string) ($row->credential_id ?? '');
                if ($id === '') {
                    continue;
                }
                $transports = json_decode((string) ($row->transports ?? '[]'), true);
                $item = [
                    'type' => 'public-key',
                    'id' => $id,
                ];
                if (is_array($transports) && $transports !== []) {
                    $item['transports'] = array_values($transports);
                }
                $allow[] = $item;
            }
        }

        $out = [
            'challenge' => base64_encode($challenge),
            'rpId' => $rpId,
            'timeout' => config('seguranca.passkeys.timeout', 60000),
            'userVerification' => 'preferred',
        ];
        if ($allow !== []) {
            $out['allowCredentials'] = $allow;
        }

        return $out;
    }

    public function verificarLogin(?string $userName, array $credentialData): ?int
    {
        $userName = trim((string) $userName);
        $chaves = array_values(array_unique(array_filter([
            $userName !== '' ? $userName : null,
            '_discoverable_',
        ])));

        $challengeOk = false;
        foreach ($chaves as $chave) {
            if (Cache::pull("passkey_login_challenge_{$chave}")) {
                $challengeOk = true;
            }
        }
        if (! $challengeOk) {
            return null;
        }

        $credentialId = $credentialData['id'] ?? null;
        if (! is_string($credentialId) || $credentialId === '') {
            return null;
        }

        $credential = DB::table('seguranca.webauthn_credential')
            ->where('credential_id', $credentialId)
            ->first();

        if ($credential === null) {
            return null;
        }

        if ($userName !== '') {
            $esperado = $this->resolverUserIdPorMatricula($userName);
            if ($esperado !== null && (int) $credential->ref_cod_usuario !== $esperado) {
                return null;
            }
        }

        $this->atualizarUltimoUso($credentialId);

        return (int) $credential->ref_cod_usuario;
    }

    public function passkeysAtivas(): bool
    {
        return (bool) config('seguranca.passkeys.enabled', true);
    }

    private function resolverUserIdPorMatricula(string $matricula): ?int
    {
        $matricula = trim($matricula);
        if ($matricula === '') {
            return null;
        }

        try {
            if (class_exists(\App\Models\LegacyEmployee::class)) {
                $id = \App\Models\LegacyEmployee::query()
                    ->whereRaw('lower(matricula) = ?', [mb_strtolower($matricula)])
                    ->value('ref_cod_pessoa_fj');
                if ($id) {
                    return (int) $id;
                }
            }
        } catch (\Throwable) {
            //
        }

        try {
            $id = DB::table('portal.funcionario')
                ->whereRaw('lower(matricula) = ?', [mb_strtolower($matricula)])
                ->value('ref_cod_pessoa_fj');

            return $id ? (int) $id : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
