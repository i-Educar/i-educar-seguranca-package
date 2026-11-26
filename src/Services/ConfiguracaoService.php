<?php

namespace iEducar\Packages\BuritiSeguranca\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ConfiguracaoService
{
    private const string TABLE = 'seguranca.configuracao';

    /**
     * Chaves editáveis na UI (fonte operacional — não usar .env em produção municipal).
     *
     * @return array{
     *   mfa_obrigatorio:bool,
     *   passkeys_enabled:bool,
     *   max_sessoes:int,
     *   mfa_janela:int,
     *   sessoes_rastrear:bool,
     *   sessoes_inativar_apos_dias:int,
     *   auditoria_enabled:bool,
     *   auditoria_reter_dias:int,
     *   revogar_tokens_ao_suspender:bool,
     *   deslogar_ao_alterar_seguranca:bool,
     *   exigir_motivo_suspensao:bool,
     *   passkeys_rp_name:string
     * }
     */
    public function obter(): array
    {
        $db = $this->lerDb();

        return [
            'mfa_obrigatorio' => $this->asBool($db['mfa_obrigatorio'] ?? config('seguranca.mfa.obrigatorio', false)),
            'passkeys_enabled' => $this->asBool($db['passkeys_enabled'] ?? config('seguranca.passkeys.enabled', true)),
            'max_sessoes' => (int) ($db['max_sessoes'] ?? config('seguranca.sessoes.max_simultaneas', 3)),
            'mfa_janela' => (int) ($db['mfa_janela'] ?? config('seguranca.mfa.janela', 1)),
            'sessoes_rastrear' => $this->asBool($db['sessoes_rastrear'] ?? config('seguranca.sessoes.rastrear', true)),
            'sessoes_inativar_apos_dias' => (int) ($db['sessoes_inativar_apos_dias'] ?? config('seguranca.sessoes.inativar_apos_dias', 30)),
            'auditoria_enabled' => $this->asBool($db['auditoria_enabled'] ?? config('seguranca.auditoria.enabled', true)),
            'auditoria_reter_dias' => (int) ($db['auditoria_reter_dias'] ?? config('seguranca.auditoria.reter_dias', 90)),
            'revogar_tokens_ao_suspender' => $this->asBool($db['revogar_tokens_ao_suspender'] ?? true),
            'deslogar_ao_alterar_seguranca' => $this->asBool($db['deslogar_ao_alterar_seguranca'] ?? true),
            'exigir_motivo_suspensao' => $this->asBool($db['exigir_motivo_suspensao'] ?? true),
            'passkeys_rp_name' => (string) ($db['passkeys_rp_name'] ?? config('seguranca.passkeys.rp_name', 'i-Educar')),
        ];
    }

    /** @param array<string, mixed> $dados */
    public function salvar(array $dados): void
    {
        if (! $this->tabelaExiste()) {
            return;
        }

        $permitidas = array_keys($this->obter());
        foreach ($dados as $chave => $valor) {
            if (! in_array($chave, $permitidas, true)) {
                continue;
            }

            $serializado = match (true) {
                is_bool($valor) => $valor ? '1' : '0',
                default => (string) $valor,
            };

            $payload = [
                'valor' => $serializado,
                'updated_at' => now(),
            ];

            if (DB::table(self::TABLE)->where('chave', $chave)->exists()) {
                DB::table(self::TABLE)->where('chave', $chave)->update($payload);
            } else {
                DB::table(self::TABLE)->insert(array_merge($payload, [
                    'chave' => $chave,
                    'created_at' => now(),
                ]));
            }
        }

        $this->aplicarAoConfig($this->obter());
    }

    public function aplicarAoConfig(?array $config = null): void
    {
        $config ??= $this->obter();

        Config::set('seguranca.mfa.obrigatorio', (bool) $config['mfa_obrigatorio']);
        Config::set('seguranca.mfa.janela', (int) $config['mfa_janela']);
        Config::set('seguranca.passkeys.enabled', (bool) $config['passkeys_enabled']);
        Config::set('seguranca.passkeys.rp_name', (string) $config['passkeys_rp_name']);
        Config::set('seguranca.sessoes.max_simultaneas', (int) $config['max_sessoes']);
        Config::set('seguranca.sessoes.rastrear', (bool) $config['sessoes_rastrear']);
        Config::set('seguranca.sessoes.inativar_apos_dias', (int) $config['sessoes_inativar_apos_dias']);
        Config::set('seguranca.auditoria.enabled', (bool) $config['auditoria_enabled']);
        Config::set('seguranca.auditoria.reter_dias', (int) $config['auditoria_reter_dias']);
        Config::set('seguranca.governanca.revogar_tokens_ao_suspender', (bool) $config['revogar_tokens_ao_suspender']);
        Config::set('seguranca.governanca.deslogar_ao_alterar_seguranca', (bool) $config['deslogar_ao_alterar_seguranca']);
        Config::set('seguranca.governanca.exigir_motivo_suspensao', (bool) $config['exigir_motivo_suspensao']);
    }

    /** @return array<string, string> */
    private function lerDb(): array
    {
        if (! $this->tabelaExiste()) {
            return [];
        }

        try {
            return DB::table(self::TABLE)->pluck('valor', 'chave')->all();
        } catch (\Throwable) {
            return [];
        }
    }

    private function tabelaExiste(): bool
    {
        try {
            return Schema::hasTable('seguranca.configuracao');
        } catch (\Throwable) {
            return false;
        }
    }

    private function asBool(mixed $valor): bool
    {
        if (is_bool($valor)) {
            return $valor;
        }

        return filter_var($valor, FILTER_VALIDATE_BOOLEAN);
    }
}
