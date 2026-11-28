<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Aparência pública
    |--------------------------------------------------------------------------
    */
    'public' => [
        'aparecer_na_home' => env('SEGURANCA_APARECER_NA_HOME', false),
        'titulo' => 'Segurança',
        'ordem' => 99,
    ],

    /*
    |--------------------------------------------------------------------------
    | Política de senha padrão
    |--------------------------------------------------------------------------
    */
    'politica_senha' => [
        'min_length' => env('SEGURANCA_SENHA_MIN_LENGTH', 8),
        'require_upper' => env('SEGURANCA_SENHA_REQUIRE_UPPER', true),
        'require_lower' => env('SEGURANCA_SENHA_REQUIRE_LOWER', true),
        'require_number' => env('SEGURANCA_SENHA_REQUIRE_NUMBER', true),
        'require_symbol' => env('SEGURANCA_SENHA_REQUIRE_SYMBOL', false),
        'history_count' => env('SEGURANCA_SENHA_HISTORY_COUNT', 5),
        'max_age_days' => env('SEGURANCA_SENHA_MAX_AGE_DAYS', 90),
        'lockout_attempts' => env('SEGURANCA_SENHA_LOCKOUT_ATTEMPTS', 5),
        'lockout_minutes' => env('SEGURANCA_SENHA_LOCKOUT_MINUTES', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | MFA (Multi-Factor Authentication)
    |--------------------------------------------------------------------------
    */
    'mfa' => [
        'obrigatorio' => env('SEGURANCA_MFA_OBRIGATORIO', false),
        'janela' => env('SEGURANCA_MFA_JANELA', 1), // ±1 intervalo de 30s
        'recovery_codes_count' => 10,
        // Em localhost / APP_ENV=local não exige desafio MFA (fatores no banco permanecem).
        'desativar_localhost' => env('SEGURANCA_MFA_DESATIVAR_LOCALHOST', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Passkeys / WebAuthn
    |--------------------------------------------------------------------------
    */
    'passkeys' => [
        'enabled' => env('SEGURANCA_PASSKEYS_ENABLED', true),
        'rp_name' => env('SEGURANCA_PASSKEYS_RP_NAME', 'i-Educar'),
        'rp_id' => env('SEGURANCA_PASSKEYS_RP_ID', null), // null = auto-detect domain
        'timeout' => 60000, // ms
    ],

    /*
    |--------------------------------------------------------------------------
    | Sessões e dispositivos
    |--------------------------------------------------------------------------
    */
    'sessoes' => [
        'max_simultaneas' => env('SEGURANCA_SESSOES_MAX', 3),
        'rastrear' => env('SEGURANCA_SESSOES_RASTREAR', true),
        'inativar_apos_dias' => env('SEGURANCA_SESSOES_INATIVAR_DIAS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Auditoria de login
    |--------------------------------------------------------------------------
    | Em produção municipal, prefira /seguranca/configuracoes (tabela
    | seguranca.configuracao) em vez de depender destas envs.
    */
    'auditoria' => [
        'enabled' => env('SEGURANCA_AUDITORIA_ENABLED', true),
        'reter_dias' => env('SEGURANCA_AUDITORIA_RETER_DIAS', 90),
    ],

    /*
    |--------------------------------------------------------------------------
    | Governança de contas (UI /seguranca/usuarios)
    |--------------------------------------------------------------------------
    */
    'governanca' => [
        'revogar_tokens_ao_suspender' => true,
        'deslogar_ao_alterar_seguranca' => true,
        'exigir_motivo_suspensao' => true,
    ],
];

