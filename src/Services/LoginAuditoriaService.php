<?php

namespace iEducar\Packages\BuritiSeguranca\Services;

use Illuminate\Support\Facades\DB;

final class LoginAuditoriaService
{
    public function registrar(int $userId, string $ip, string $userAgent, string $resultado = 'ok'): void
    {
        if (! config('seguranca.auditoria.enabled', true)) {
            return;
        }

        $deviceLabel = match (true) {
            (bool) preg_match('/iPad|Tablet/i', $userAgent) => 'Tablet',
            (bool) preg_match('/Mobile|Android|iPhone|iPod/i', $userAgent) => 'Mobile',
            default => 'Desktop',
        };

        DB::table('seguranca.login_evento')->insert([
            'ref_cod_usuario' => $userId,
            'ip' => $ip,
            'user_agent' => $userAgent,
            'device_label' => $deviceLabel,
            'resultado' => $resultado,
            'created_at' => now(),
        ]);
    }

    public function listarEventos(int $userId, int $limit = 30): array
    {
        return DB::table('seguranca.login_evento')
            ->where('ref_cod_usuario', $userId)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(static fn ($e): array => [
                'id' => $e->id,
                'ip' => $e->ip,
                'device_label' => $e->device_label,
                'resultado' => $e->resultado,
                'created_at' => $e->created_at,
                'sucesso' => in_array($e->resultado, ['ok', 'mfa_ok', 'passkey_ok'], true),
            ])
            ->all();
    }

    public function limparAntigos(): int
    {
        $dias = (int) config('seguranca.auditoria.reter_dias', 90);

        return DB::table('seguranca.login_evento')
            ->where('created_at', '<', now()->subDays($dias))
            ->delete();
    }
}
