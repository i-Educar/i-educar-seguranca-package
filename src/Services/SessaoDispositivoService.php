<?php

namespace iEducar\Packages\BuritiSeguranca\Services;

use Illuminate\Support\Facades\DB;

final class SessaoDispositivoService
{
    public function registrarOuAtualizar(int $userId, string $sessionId, string $ip, string $userAgent): void
    {
        $meta = $this->parseUserAgent($userAgent);

        $existente = DB::table('seguranca.sessao_dispositivo')
            ->where('ref_cod_usuario', $userId)
            ->where('session_id', $sessionId)
            ->whereNull('revoked_at')
            ->first();

        if ($existente) {
            DB::table('seguranca.sessao_dispositivo')
                ->where('id', $existente->id)
                ->update([
                    'last_seen_at' => now(),
                    'ip' => $ip,
                    'user_agent' => $userAgent,
                ]);

            return;
        }

        $maxSimultaneas = (int) config('seguranca.sessoes.max_simultaneas', 3);
        $this->enforcarLimiteSimultaneas($userId, $maxSimultaneas);

        DB::table('seguranca.sessao_dispositivo')->insert([
            'ref_cod_usuario' => $userId,
            'session_id' => $sessionId,
            'ip' => $ip,
            'user_agent' => $userAgent,
            'device_label' => $meta['label'],
            'platform' => $meta['platform'],
            'browser' => $meta['browser'],
            'cookie_id' => substr(hash('sha256', $sessionId), 0, 16),
            'created_at' => now(),
            'last_seen_at' => now(),
        ]);
    }

    public function listarSessoesAtivas(int $userId): array
    {
        $sessionAtual = session()->getId();

        return DB::table('seguranca.sessao_dispositivo')
            ->where('ref_cod_usuario', $userId)
            ->whereNull('revoked_at')
            ->orderByDesc('last_seen_at')
            ->get()
            ->map(static fn ($s): array => [
                'id' => $s->id,
                'device_label' => $s->device_label,
                'platform' => $s->platform,
                'browser' => $s->browser,
                'ip' => $s->ip,
                'session_id_truncado' => substr((string) $s->session_id, 0, 8).'…',
                'cookie_id' => $s->cookie_id,
                'last_seen_at' => $s->last_seen_at,
                'created_at' => $s->created_at,
                'is_current' => $sessionAtual !== '' && hash_equals((string) $s->session_id, $sessionAtual),
            ])
            ->all();
    }

    /**
     * @return bool|string true = revogada; 'atual' = era a sessão corrente (caller deve logout)
     */
    public function revogarSessao(int $userId, int $sessaoId): bool|string
    {
        $sessao = DB::table('seguranca.sessao_dispositivo')
            ->where('id', $sessaoId)
            ->where('ref_cod_usuario', $userId)
            ->first();

        if (! $sessao) {
            return false;
        }

        DB::table('seguranca.sessao_dispositivo')
            ->where('id', $sessaoId)
            ->update(['revoked_at' => now()]);

        $sessionId = (string) $sessao->session_id;
        $this->tentarInvalidarSessao($sessionId);

        $atual = (string) session()->getId();
        if ($atual !== '' && hash_equals($atual, $sessionId)) {
            return 'atual';
        }

        return true;
    }

    public function revogarOutrasSessoes(int $userId, string $sessaoAtual): int
    {
        $sessoes = DB::table('seguranca.sessao_dispositivo')
            ->where('ref_cod_usuario', $userId)
            ->where('session_id', '!=', $sessaoAtual)
            ->whereNull('revoked_at')
            ->get();

        foreach ($sessoes as $sessao) {
            $this->revogarSessao($userId, (int) $sessao->id);
        }

        return $sessoes->count();
    }

    /** Revoga todas as sessões rastreadas do usuário (admin / governança). */
    public function revogarTodasDoUsuario(int $userId): int
    {
        $sessoes = DB::table('seguranca.sessao_dispositivo')
            ->where('ref_cod_usuario', $userId)
            ->whereNull('revoked_at')
            ->get();

        foreach ($sessoes as $sessao) {
            $this->revogarSessao($userId, (int) $sessao->id);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            try {
                DB::table('sessions')->where('user_id', $userId)->delete();
            } catch (\Throwable) {
                //
            }
        }

        return $sessoes->count();
    }

    /**
     * @return array{label:string,platform:string,browser:string}
     */
    private function parseUserAgent(string $userAgent): array
    {
        $ua = $userAgent;
        $mobile = (bool) preg_match('/Mobile|Android|iPhone|iPad|iPod/i', $ua);
        $tablet = (bool) preg_match('/iPad|Tablet/i', $ua);

        $platform = match (true) {
            (bool) preg_match('/Android/i', $ua) => 'Android',
            (bool) preg_match('/iPhone|iPad|iPod/i', $ua) => 'iOS',
            (bool) preg_match('/Windows/i', $ua) => 'Windows',
            (bool) preg_match('/Mac OS X|Macintosh/i', $ua) => 'macOS',
            (bool) preg_match('/Linux/i', $ua) => 'Linux',
            default => 'Desconhecido',
        };

        $browser = match (true) {
            (bool) preg_match('/Edg\//i', $ua) => 'Edge',
            (bool) preg_match('/Chrome\//i', $ua) && ! preg_match('/Edg\//i', $ua) => 'Chrome',
            (bool) preg_match('/Safari\//i', $ua) && ! preg_match('/Chrome\//i', $ua) => 'Safari',
            (bool) preg_match('/Firefox\//i', $ua) => 'Firefox',
            default => 'Navegador',
        };

        $tipo = $tablet ? 'Tablet' : ($mobile ? 'Mobile' : 'Desktop');

        return [
            'label' => $tipo.' · '.$browser,
            'platform' => $platform,
            'browser' => $browser,
        ];
    }

    private function enforcarLimiteSimultaneas(int $userId, int $maxSimultaneas): void
    {
        if ($maxSimultaneas <= 0) {
            return;
        }

        $count = DB::table('seguranca.sessao_dispositivo')
            ->where('ref_cod_usuario', $userId)
            ->whereNull('revoked_at')
            ->count();

        if ($count < $maxSimultaneas) {
            return;
        }

        $paraRevogar = $count - $maxSimultaneas + 1;
        $ids = DB::table('seguranca.sessao_dispositivo')
            ->where('ref_cod_usuario', $userId)
            ->whereNull('revoked_at')
            ->orderBy('last_seen_at')
            ->limit($paraRevogar)
            ->pluck('id');

        DB::table('seguranca.sessao_dispositivo')
            ->whereIn('id', $ids)
            ->update(['revoked_at' => now()]);

        foreach ($ids as $id) {
            $sessao = DB::table('seguranca.sessao_dispositivo')->find($id);
            if ($sessao) {
                $this->tentarInvalidarSessao((string) $sessao->session_id);
            }
        }
    }

    /**
     * Invalida a sessão no driver real (redis/file/database).
     * Antes só apagava arquivo/tabela — com SESSION_DRIVER=redis o usuário
     * permanecia autenticado após "encerrar".
     */
    private function tentarInvalidarSessao(string $sessionId): void
    {
        if ($sessionId === '') {
            return;
        }

        try {
            $handler = app('session')->getHandler();
            if (is_object($handler) && method_exists($handler, 'destroy')) {
                $handler->destroy($sessionId);
            }
        } catch (\Throwable) {
            //
        }

        // Fallbacks explícitos (ambientes / drivers custom).
        $sessionPath = storage_path('framework/sessions/'.$sessionId);
        if (is_file($sessionPath)) {
            @unlink($sessionPath);
        }

        $driver = (string) config('session.driver');
        if ($driver === 'database') {
            try {
                DB::table(config('session.table', 'sessions'))
                    ->where('id', $sessionId)
                    ->delete();
            } catch (\Throwable) {
                //
            }
        }

        if ($driver === 'redis') {
            $this->tentarApagarChaveRedis($sessionId);
        }
    }

    private function tentarApagarChaveRedis(string $sessionId): void
    {
        try {
            $connection = config('session.connection');
            $redis = $connection
                ? \Illuminate\Support\Facades\Redis::connection($connection)
                : \Illuminate\Support\Facades\Redis::connection();

            $cookie = (string) config('session.cookie', 'laravel_session');
            $prefixos = array_values(array_unique(array_filter([
                '',
                $cookie.':',
                config('database.redis.options.prefix'),
                (string) config('cache.prefix', ''),
            ], static fn ($p) => $p !== null)));

            foreach ($prefixos as $prefixo) {
                $redis->del($prefixo.$sessionId);
            }
        } catch (\Throwable) {
            // predis/phpredis / prefixo municipal
        }
    }
}
