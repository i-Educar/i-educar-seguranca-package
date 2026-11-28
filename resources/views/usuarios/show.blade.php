@extends('seguranca::layout')

@section('titulo', 'Governança de usuário')
@section('titulo-tela', $user->name)
@section('icone-tela', 'fa-user')
@section('lead', 'Login: '.$user->login.' · Ações de risco com efeito imediato em tokens, sessões e fatores.')

@section('acoes-topo')
    <a class="botao claro sm icone" href="{{ route('seguranca.usuarios.index') }}" title="Lista" aria-label="Lista"><i aria-hidden="true" class="fa fa-arrow-left"></i></a>
    <a class="botao claro sm icone" href="{{ url('/intranet/educar_usuario_det.php?cod_usuario='.$user- title="getAuthIdentifier()) }}&quot;> Ficha legada" aria-label="getAuthIdentifier()) }}&quot;> Ficha legada">getAuthIdentifier()) }}"><i aria-hidden="true" class="fa fa-external-link"></i></a>
@endsection

@section('conteudo')
@php
    $iconeDispositivo = static function (array $s): string {
        $rotulo = strtolower((string) ($s['device_label'] ?? ''));
        if (str_contains($rotulo, 'tablet')) return 'fa-tablet';
        if (str_contains($rotulo, 'mobile')) return 'fa-mobile';
        return 'fa-desktop';
    };
@endphp

<section class="aviso-portal">
    <p>
        <strong>Boas práticas.</strong>
        Prefira <em>forçar logout</em> ou <em>revogar tokens</em> antes de suspender, quando o incidente for só de sessão.
        Suspensão é o controle mais forte: conta inativa + tokens + sessões + passkeys.
        Suspensão do <strong>módulo</strong> ou da <strong>cidade</strong> não é feita aqui.
    </p>
</section>

<div class="numeros">
    <article class="{{ $ativo ? 'ok' : 'warn' }}">
        <div class="kpi-ico"><i class="fa fa-{{ $ativo ? 'check' : 'ban' }}"></i></div>
        <span>Status</span>
        <strong>{{ $ativo ? 'Ativo' : 'Suspenso' }}</strong>
    </article>
    <article class="info">
        <div class="kpi-ico"><i class="fa fa-key"></i></div>
        <span>Tokens API</span>
        <strong>{{ count($tokens) }}</strong>
    </article>
    <article class="warn">
        <div class="kpi-ico"><i class="fa fa-desktop"></i></div>
        <span>Sessões ativas</span>
        <strong>{{ count($sessoes) }}</strong>
    </article>
    <article>
        <div class="kpi-ico"><i class="fa fa-mobile"></i></div>
        <span>MFA / Passkeys</span>
        <strong>{{ !empty($mfa->enabled_at) ? 'MFA' : '—' }} / {{ $passkeys->count() }}</strong>
    </article>
</div>

@if(!$ativo && $motivo !== '')
    <p class="flash erro">Motivo da suspensão: {{ $motivo }}</p>
@endif

<section class="bloco">
    <h2><i class="fa fa-exclamation-triangle"></i> Ações de governança</h2>
    <p class="lead-bloco">Exigem permissão de cadastro no processo Usuários. Não é possível aplicar na própria conta.</p>

    <div class="acoes-linha">
        <form method="POST" action="{{ route('seguranca.usuarios.forcar-logout', $user->getAuthIdentifier()) }}" onsubmit="return confirm('Forçar logout em todos os dispositivos?')">
            @csrf
            <button type="submit" class="botao claro"><i class="fa fa-sign-out"></i> Forçar logout</button>
        </form>
        <form method="POST" action="{{ route('seguranca.usuarios.revogar-acessos', $user->getAuthIdentifier()) }}" onsubmit="return confirm('Revogar todos os tokens API e sessões web?')">
            @csrf
            <button type="submit" class="botao claro"><i class="fa fa-key"></i> Revogar tokens e sessões</button>
        </form>
        <form method="POST" action="{{ route('seguranca.usuarios.resetar-fatores', $user->getAuthIdentifier()) }}" onsubmit="return confirm('Desativar MFA e remover passkeys? O usuário precisará reconfigurar.')">
            @csrf
            <button type="submit" class="botao claro"><i class="fa fa-refresh"></i> Resetar MFA/passkeys</button>
        </form>
    </div>

    <hr style="border:0;border-top:1px solid var(--linha);margin:16px 0">

    @if($ativo)
        <form method="POST" action="{{ route('seguranca.usuarios.suspender', $user->getAuthIdentifier()) }}" onsubmit="return confirm('Suspender este usuário? Conta, tokens, sessões e passkeys serão encerrados.')">
            @csrf
            <div class="form-grid">
                <label style="grid-column:1/-1">Motivo da suspensão {{ !empty($config['exigir_motivo_suspensao']) ? '(obrigatório)' : '(opcional)' }}
                    <input type="text" name="motivo" maxlength="255" {{ !empty($config['exigir_motivo_suspensao']) ? 'required' : '' }} placeholder="Ex.: credencial comprometida, desligamento, incidente">
                </label>
            </div>
            <div class="acoes-linha">
                <button type="submit" class="botao perigo"><i class="fa fa-ban"></i> Suspender usuário</button>
            </div>
        </form>
    @else
        <form method="POST" action="{{ route('seguranca.usuarios.reativar', $user->getAuthIdentifier()) }}" onsubmit="return confirm('Reativar este usuário?')">
            @csrf
            <button type="submit" class="botao"><i class="fa fa-check"></i> Reativar usuário</button>
        </form>
    @endif
</section>

<section class="bloco">
    <h2><i class="fa fa-key"></i> Tokens / API keys</h2>
    @if(count($tokens) === 0)
        <p class="texto-suave">Nenhum token Sanctum ativo.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Criado</th>
                    <th>Último uso</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($tokens as $t)
                    <tr>
                        <td>{{ $t['name'] }}</td>
                        <td class="texto-suave">{{ $t['created_at'] ? date('d/m/Y H:i', strtotime($t['created_at'])) : '—' }}</td>
                        <td class="texto-suave">{{ $t['last_used_at'] ? date('d/m/Y H:i', strtotime($t['last_used_at'])) : 'Nunca' }}</td>
                        <td>
                            <form method="POST" action="{{ route('seguranca.usuarios.revogar-token', [$user->getAuthIdentifier(), $t['id']]) }}" onsubmit="return confirm('Revogar este token?')">
                                @csrf
                                <button type="submit" class="botao perigo sm"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<section class="bloco">
    <h2><i class="fa fa-desktop"></i> Sessões ativas</h2>
    @if(count($sessoes) === 0)
        <p class="texto-suave">Nenhuma sessão rastreada.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Dispositivo</th>
                    <th>IP</th>
                    <th>Última atividade</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sessoes as $s)
                    <tr>
                        <td><i class="fa {{ $iconeDispositivo($s) }}"></i> {{ $s['device_label'] }}</td>
                        <td class="texto-suave">{{ $s['ip'] }}</td>
                        <td class="texto-suave">{{ date('d/m/Y H:i', strtotime($s['last_seen_at'])) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
@endsection
