@extends('seguranca::layout')

@section('titulo', 'Configurações de Segurança')
@section('titulo-tela', 'Configurações')
@section('icone-tela', 'fa-cog')
@section('lead', 'Tudo editável nesta tela e salvo no município — sem depender de .env ou arquivos de deploy.')

@section('acoes-topo')
    <a class="botao claro sm icone" href="{{ route('seguranca.hub') }}" title="Painel" aria-label="Painel"><i aria-hidden="true" class="fa fa-arrow-left"></i></a>
    <a class="botao claro sm icone" href="{{ route('seguranca.hub.politicas') }}" title="Políticas de senha" aria-label="Políticas de senha"><i aria-hidden="true" class="fa fa-key"></i></a>
@endsection

@section('conteudo')
<section class="aviso-portal">
    <p><strong>Fonte operacional.</strong> Valores em <code>seguranca.configuracao</code>, aplicados em runtime. Variáveis de ambiente servem só como fallback inicial. Suspensão de <em>módulo</em> e de <em>cidade</em> não entram aqui.</p>
</section>

<form method="POST" action="{{ route('seguranca.hub.configuracoes.salvar') }}">
    @csrf

    <section class="bloco">
        <h2><i class="fa fa-lock"></i> Autenticação</h2>
        <div style="display:grid;gap:12px;margin-bottom:14px">
            <label class="check">
                <input type="checkbox" name="mfa_obrigatorio" value="1" {{ !empty($config['mfa_obrigatorio']) ? 'checked' : '' }}>
                MFA obrigatório para todos os usuários
            </label>
            <label class="check">
                <input type="checkbox" name="passkeys_enabled" value="1" {{ !empty($config['passkeys_enabled']) ? 'checked' : '' }}>
                Permitir passkeys (WebAuthn / biometria)
            </label>
        </div>
        <div class="form-grid">
            <label>Janela MFA (± intervalos de 30s)
                <input type="number" name="mfa_janela" value="{{ old('mfa_janela', $config['mfa_janela']) }}" min="0" max="5" required>
            </label>
            <label>Nome do serviço (passkeys RP)
                <input type="text" name="passkeys_rp_name" value="{{ old('passkeys_rp_name', $config['passkeys_rp_name']) }}" maxlength="80" required>
            </label>
        </div>
    </section>

    <section class="bloco">
        <h2><i class="fa fa-desktop"></i> Sessões e dispositivos</h2>
        <div style="display:grid;gap:12px;margin-bottom:14px">
            <label class="check">
                <input type="checkbox" name="sessoes_rastrear" value="1" {{ !empty($config['sessoes_rastrear']) ? 'checked' : '' }}>
                Rastrear sessões e dispositivos no login
            </label>
        </div>
        <div class="form-grid">
            <label>Sessões simultâneas por usuário
                <input type="number" name="max_sessoes" value="{{ old('max_sessoes', $config['max_sessoes']) }}" min="1" max="20" required>
            </label>
            <label>Inativar sessão após (dias sem uso)
                <input type="number" name="sessoes_inativar_apos_dias" value="{{ old('sessoes_inativar_apos_dias', $config['sessoes_inativar_apos_dias']) }}" min="1" max="365" required>
            </label>
        </div>
    </section>

    <section class="bloco">
        <h2><i class="fa fa-users"></i> Governança de contas</h2>
        <p class="lead-bloco">Camadas de contenção de risco ao administrar usuários em /seguranca/usuarios.</p>
        <div style="display:grid;gap:12px">
            <label class="check">
                <input type="checkbox" name="revogar_tokens_ao_suspender" value="1" {{ !empty($config['revogar_tokens_ao_suspender']) ? 'checked' : '' }}>
                Ao suspender, revogar tokens/API keys automaticamente
            </label>
            <label class="check">
                <input type="checkbox" name="deslogar_ao_alterar_seguranca" value="1" {{ !empty($config['deslogar_ao_alterar_seguranca']) ? 'checked' : '' }}>
                Ao alterar segurança da conta (tokens, MFA, passkeys), forçar logout
            </label>
            <label class="check">
                <input type="checkbox" name="exigir_motivo_suspensao" value="1" {{ !empty($config['exigir_motivo_suspensao']) ? 'checked' : '' }}>
                Exigir motivo ao suspender usuário
            </label>
        </div>
    </section>

    <section class="bloco">
        <h2><i class="fa fa-history"></i> Auditoria</h2>
        <div style="display:grid;gap:12px;margin-bottom:14px">
            <label class="check">
                <input type="checkbox" name="auditoria_enabled" value="1" {{ !empty($config['auditoria_enabled']) ? 'checked' : '' }}>
                Registrar eventos de login e governança
            </label>
        </div>
        <div class="form-grid" style="max-width:280px">
            <label>Reter eventos (dias)
                <input type="number" name="auditoria_reter_dias" value="{{ old('auditoria_reter_dias', $config['auditoria_reter_dias']) }}" min="7" max="730" required>
            </label>
        </div>
    </section>

    <section class="bloco">
        <h2><i class="fa fa-info-circle"></i> Fora deste formulário (de propósito)</h2>
        <ul style="margin:0;padding-left:18px;line-height:1.7;color:var(--suave)">
            <li><a href="{{ route('seguranca.hub.politicas') }}">Políticas de senha</a> — tela dedicada (complexidade, histórico, lockout).</li>
            <li><a href="{{ url('/configuracoes/modulos?modulo=seguranca&abrir=1') }}">Ativar/desativar módulo Segurança</a> — Laguna / Módulos.</li>
            <li>Suspender município/cidade — Configurações gerais do i-Educar.</li>
        </ul>
        <div class="acoes-linha">
            <button type="submit" class="botao"><i class="fa fa-save"></i> Salvar configurações</button>
            <a href="{{ route('seguranca.hub') }}" class="botao claro">Voltar</a>
        </div>
    </section>
</form>
@endsection
