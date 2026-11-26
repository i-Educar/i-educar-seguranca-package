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

    public function gerarOptionsLogin(string $userName): array
    {
        $challenge = Str::random(32);
        $rpId = config('seguranca.passkeys.rp_id') ?? request()->getHost();

        // Armazenar challenge global
        Cache::put("passkey_login_challenge_{$userName}", $challenge, 300);

        return [
            'challenge' => base64_encode($challenge),
            'rpId' => $rpId,
            'timeout' => config('seguranca.passkeys.timeout', 60000),
            'userVerification' => 'preferred',
        ];
    }

    public function verificarLogin(string $userName, array $credentialData): ?int
    {
        $challenge = Cache::get("passkey_login_challenge_{$userName}");
        
        if (!$challenge) {
            return null;
        }

        Cache::forget("passkey_login_challenge_{$userName}");

        // Buscar credencial e retornar userId (implementação simplificada)
        $credentialId = $credentialData['id'] ?? null;
        
        if (!$credentialId) {
            return null;
        }

        $credential = DB::table('seguranca.webauthn_credential')
            ->where('credential_id', $credentialId)
            ->first();

        if ($credential) {
            $this->atualizarUltimoUso($credentialId);
            return $credential->ref_cod_usuario;
        }

        return null;
    }
}
