@extends('seguranca::layout')

@section('titulo', 'Painel de Segurança')
@section('titulo-tela', 'Painel de Segurança')
@section('icone-tela', 'fa-th-large')
@section('lead', 'Governança de contas, MFA, políticas e risco operacional do município.')

@section('acoes-topo')
    <a class="botao claro sm icone" href="{{ route('seguranca.minha.index') }}" title="Minha segurança" aria-label="Minha segurança"><i aria-hidden="true" class="fa fa-user-secret"></i></a>
    @if(!empty($podeUsuarios))
        <a class="botao sm icone" href="{{ route('seguranca.usuarios.index') }}" title="Usuários" aria-label="Usuários"><i aria-hidden="true" class="fa fa-users"></i></a>
    @endif
@endsection

@section('conteudo')
<section class="aviso-portal">
    <p><strong>Camadas distintas.</strong> Contas ficam neste módulo. Ligar/desligar <em>módulos</em> continua em Configurações → Módulos. Suspender a <em>cidade</em> permanece nas Configurações gerais / governança municipal.</p>
</section>

<div class="numeros">
    <article class="ok">
        <div class="kpi-ico"><i class="fa fa-mobile"></i></div>
        <span>Usuários com MFA</span>
        <strong>{{ $stats['usuarios_mfa'] }}</strong>
    </article>
    <article class="info">
        <div class="kpi-ico"><i class="fa fa-key"></i></div>
        <span>Usuários com Passkeys</span>
        <strong>{{ $stats['usuarios_passkeys'] }}</strong>
    </article>
    <article class="warn">
        <div class="kpi-ico"><i class="fa fa-desktop"></i></div>
        <span>Sessões ativas</span>
        <strong>{{ $stats['sessoes_ativas'] }}</strong>
    </article>
    <article>
        <div class="kpi-ico"><i class="fa fa-sign-in"></i></div>
        <span>Logins hoje</span>
        <strong>{{ $stats['logins_hoje'] }}</strong>
    </article>
</div>

<section class="bloco">
    <h2><i class="fa fa-compass"></i> Atalhos</h2>
    <p class="lead-bloco">Cada atalho leva a um destino diferente.</p>
    <ul class="atalhos">
        @if(!empty($podeUsuarios))
            <li>
                <a href="{{ route('seguranca.usuarios.index') }}">
                    <i class="fa fa-users"></i>
                    <span>Usuários e acessos<small>Suspender, revogar tokens e forçar logout</small></span>
                </a>
            </li>
        @endif
        <li>
            <a href="{{ route('seguranca.hub.politicas') }}">
                <i class="fa fa-key"></i>
                <span>Políticas de senha<small>Mínimo {{ $politica['min_length'] }} caracteres · histórico {{ $politica['history_count'] }}</small></span>
            </a>
        </li>
        <li>
            <a href="{{ route('seguranca.hub.configuracoes') }}">
                <i class="fa fa-cog"></i>
                <span>Configurações do módulo<small>MFA {{ !empty($config['mfa_obrigatorio']) ? 'obrigatório' : 'opcional' }} · {{ $config['max_sessoes'] ?? 3 }} sessões · passkeys {{ !empty($config['passkeys_enabled']) ? 'on' : 'off' }}</small></span>
            </a>
        </li>
        <li>
            <a href="{{ url('/configuracoes/modulos?modulo=seguranca&abrir=1') }}">
                <i class="fa fa-power-off"></i>
                <span>Ativar / desativar módulo<small>Suspensão do pacote Buriti (não é conta de usuário)</small></span>
            </a>
        </li>
    </ul>
</section>

<section class="bloco">
    <h2><i class="fa fa-shield"></i> Gestão de risco (resumo)</h2>
    <ul style="margin:0;padding-left:18px;line-height:1.7;color:var(--suave)">
        <li>Revogue tokens e force logout ao menor indício de comprometimento.</li>
        <li>Exija MFA nos perfis com acesso a dados sensíveis.</li>
        <li>Limite sessões simultâneas e audite logins regularmente.</li>
        <li>Suspenda a conta (não o município) quando o risco for individual.</li>
    </ul>
</section>
@endsection
