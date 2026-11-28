@extends('seguranca::layout')

@section('titulo', 'Sessões ativas')
@section('titulo-tela', 'Sessões e dispositivos')
@section('icone-tela', 'fa-desktop')
@section('lead', 'Gerencie onde sua conta está conectada agora.')

@section('acoes-topo')
    <a class="botao claro sm icone" href="{{ route('seguranca.minha.index') }}" title="Minha segurança" aria-label="Minha segurança"><i aria-hidden="true" class="fa fa-arrow-left"></i></a>
@endsection

@section('conteudo')
@php
    $iconeDispositivo = static function (array $s): string {
        $rotulo = strtolower((string) ($s['device_label'] ?? ''));
        $plataforma = strtolower((string) ($s['platform'] ?? ''));
        if (str_contains($rotulo, 'tablet') || str_contains($plataforma, 'ipad')) {
            return 'fa-tablet';
        }
        if (str_contains($rotulo, 'mobile') || in_array($plataforma, ['android', 'ios'], true)) {
            return 'fa-mobile';
        }

        return 'fa-desktop';
    };
@endphp

<section class="bloco">
    <h2><i class="fa fa-desktop"></i> Sessões ativas</h2>
    @if(count($sessoes) > 0)
        <table>
            <thead>
                <tr>
                    <th>Dispositivo</th>
                    <th>IP</th>
                    <th>Última atividade</th>
                    <th>Conectado em</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($sessoes as $sessao)
                    <tr>
                        <td>
                            <i class="fa {{ $iconeDispositivo($sessao) }}"></i>
                            <strong>{{ $sessao['device_label'] }}</strong>
                            <span class="texto-suave"> · {{ $sessao['platform'] }} · {{ $sessao['browser'] }}</span>
                            @if(!empty($sessao['is_current']))
                                <span class="badge ok">Este dispositivo</span>
                            @endif
                        </td>
                        <td class="texto-suave">{{ $sessao['ip'] }}<br><small>ID: {{ $sessao['session_id_truncado'] }}</small></td>
                        <td class="texto-suave">{{ date('d/m/Y H:i', strtotime($sessao['last_seen_at'])) }}</td>
                        <td class="texto-suave">{{ date('d/m/Y H:i', strtotime($sessao['created_at'])) }}</td>
                        <td>
                            @if(empty($sessao['is_current']))
                                <form method="POST" action="{{ route('seguranca.sessoes.revogar', $sessao['id']) }}" onsubmit="return confirm('Encerrar esta sessão?')">
                                    @csrf
                                    <button type="submit" class="botao perigo sm"><i class="fa fa-times"></i> Encerrar</button>
                                </form>
                            @else
                                <span class="texto-suave">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if(count($sessoes) > 1)
            <form method="POST" action="{{ route('seguranca.sessoes.revogar-outras') }}" class="acoes-linha" onsubmit="return confirm('Encerrar todas as outras sessões? Você permanece só neste dispositivo.')">
                @csrf
                <button type="submit" class="botao perigo"><i class="fa fa-ban"></i> Encerrar todas as outras</button>
            </form>
            <p class="texto-suave">Útil se você suspeitar de acesso indevido.</p>
        @endif
    @else
        <p class="texto-suave">Nenhuma sessão ativa encontrada.</p>
    @endif
</section>

<section class="bloco">
    <h2><i class="fa fa-shield"></i> Dicas</h2>
    <ul style="margin:0;padding-left:18px;color:var(--suave);line-height:1.7">
        <li>Encerre a sessão em computadores compartilhados</li>
        <li>Se aparecer um dispositivo desconhecido, encerre imediatamente</li>
        <li>Mantenha navegador e sistema atualizados</li>
        <li>Ative MFA para uma camada extra de proteção</li>
    </ul>
</section>
@endsection
