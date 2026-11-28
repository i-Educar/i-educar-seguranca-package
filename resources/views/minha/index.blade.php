@extends('seguranca::layout')

@section('titulo', 'Minha Segurança')
@section('titulo-tela', 'Minha segurança')
@section('icone-tela', 'fa-user-secret')
@section('lead', 'MFA, passkeys, sessões e histórico da sua conta.')

@section('acoes-topo')
    <a class="botao claro sm icone" href="{{ route('seguranca.sessoes.listar') }}" title="Sessões" aria-label="Sessões"><i aria-hidden="true" class="fa fa-desktop"></i></a>
    <a class="botao sm icone" href="{{ route('seguranca.minha.mfa') }}" title="MFA" aria-label="MFA"><i aria-hidden="true" class="fa fa-mobile"></i></a>
@endsection

@section('conteudo')
@php
    $passkeysOk = (bool) config('seguranca.passkeys.enabled', true);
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
    <h2><i class="fa fa-key"></i> Política de senha</h2>
    <p class="lead-bloco">Regras aplicadas à sua conta neste município.</p>
    <ul style="margin:0;padding-left:18px;line-height:1.7">
        <li>Comprimento mínimo: <strong>{{ $politica['min_length'] }}</strong> caracteres</li>
        @if($politica['require_upper'])<li>Deve conter letra <strong>maiúscula</strong></li>@endif
        @if($politica['require_lower'])<li>Deve conter letra <strong>minúscula</strong></li>@endif
        @if($politica['require_number'])<li>Deve conter <strong>número</strong></li>@endif
        @if($politica['require_symbol'])<li>Deve conter <strong>caractere especial</strong></li>@endif
        @if($politica['history_count'] > 0)
            <li>Não pode reutilizar as últimas <strong>{{ $politica['history_count'] }}</strong> senhas</li>
        @endif
    </ul>
</section>

<section class="bloco">
    <h2><i class="fa fa-mobile"></i> Autenticação em dois fatores (MFA)</h2>
    @if(!empty($mfaData['enabled']))
        <p class="flash ok" style="margin-bottom:12px"><i class="fa fa-check-circle"></i> MFA está <strong>ativo</strong> na sua conta.</p>
        <div class="acoes-linha">
            <a href="{{ route('seguranca.minha.mfa') }}" class="botao"><i class="fa fa-cog"></i> Gerenciar MFA</a>
            <form method="POST" action="{{ route('seguranca.minha.mfa.desativar') }}" style="display:inline" onsubmit="return confirm('Desativar o MFA desta conta?')">
                @csrf
                <input type="hidden" name="confirmacao" value="1">
                <button type="submit" class="botao perigo"><i class="fa fa-times"></i> Desativar MFA</button>
            </form>
        </div>
    @else
        <p class="flash erro" style="margin-bottom:12px;background:#fff6e8;color:var(--ambar)"><i class="fa fa-exclamation-triangle"></i> MFA ainda <strong>não está ativo</strong>.</p>
        <p class="texto-suave">Use um autenticador (Google Authenticator, Microsoft Authenticator ou Authy) para gerar códigos de 6 dígitos no login.</p>
        <div class="acoes-linha">
            <a href="{{ route('seguranca.minha.mfa') }}" class="botao"><i class="fa fa-shield"></i> Configurar MFA</a>
        </div>
    @endif
</section>

<section class="bloco">
    <h2><i class="fa fa-key"></i> Passkeys</h2>
    <p class="lead-bloco">Autenticação biométrica ou chave de segurança (WebAuthn).</p>

    @if(count($passkeys) > 0)
        <table>
            <thead>
                <tr>
                    <th>Dispositivo</th>
                    <th>Registrado em</th>
                    <th>Último uso</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($passkeys as $pk)
                    <tr>
                        <td><i class="fa fa-mobile"></i> {{ $pk['alias'] }}</td>
                        <td class="texto-suave">@dataAbs($pk['created_at'])</td>
                        <td class="texto-suave">{{ \iEducar\Packages\BuritiLagunaAmbiente\Support\DataHora::ou($pk['last_used_at'] ?? null, 'Nunca', false) }}</td>
                        <td>
                            <form method="POST" action="{{ route('seguranca.passkeys.remover', $pk['id']) }}" onsubmit="return confirm('Remover este dispositivo?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="botao perigo sm"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="texto-suave">Nenhum dispositivo registrado.</p>
    @endif

    <div class="acoes-linha">
        <button type="button" id="btnAddPasskey" class="botao" {{ $passkeysOk ? '' : 'disabled' }}>
            <i class="fa fa-plus"></i> Adicionar dispositivo
        </button>
    </div>
    @if(!$passkeysOk)
        <p class="texto-suave">Passkeys estão desabilitadas nas configurações do módulo.</p>
    @else
        <p class="texto-suave" id="passkeyMsg">Requer HTTPS (ou localhost) e navegador com WebAuthn.</p>
    @endif
</section>

<section class="bloco">
    <h2><i class="fa fa-desktop"></i> Sessões e dispositivos</h2>
    <p class="lead-bloco">Dispositivos conectados agora. Você pode encerrar acessos que não reconheça.</p>

    @if(count($sessoes) > 0)
        <table>
            <thead>
                <tr>
                    <th>Dispositivo</th>
                    <th>IP</th>
                    <th>Última atividade</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($sessoes as $sessao)
                    <tr>
                        <td>
                            <i class="fa {{ $iconeDispositivo($sessao) }}"></i>
                            {{ $sessao['device_label'] }}
                            @if(!empty($sessao['is_current']))
                                <span class="badge ok">Este dispositivo</span>
                            @endif
                        </td>
                        <td class="texto-suave">{{ $sessao['ip'] }}</td>
                        <td class="texto-suave">@data($sessao['last_seen_at'])</td>
                        <td>
                            @if(empty($sessao['is_current']))
                                <form method="POST" action="{{ route('seguranca.sessoes.revogar', $sessao['id']) }}" onsubmit="return confirm('Encerrar esta sessão?')">
                                    @csrf
                                    <button type="submit" class="botao perigo sm"><i class="fa fa-times"></i> Encerrar</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if(count($sessoes) > 1)
            <form method="POST" action="{{ route('seguranca.sessoes.revogar-outras') }}" class="acoes-linha" onsubmit="return confirm('Encerrar todas as outras sessões?')">
                @csrf
                <button type="submit" class="botao perigo"><i class="fa fa-ban"></i> Encerrar todas as outras</button>
            </form>
        @endif
    @else
        <p class="texto-suave">Nenhuma sessão ativa registrada.</p>
    @endif
</section>

<section class="bloco">
    <h2><i class="fa fa-history"></i> Histórico de logins</h2>
    <p class="lead-bloco">Últimos 30 eventos da sua conta.</p>
    @if(count($historico) > 0)
        <table>
            <thead>
                <tr>
                    <th>Data/hora</th>
                    <th>IP</th>
                    <th>Dispositivo</th>
                    <th>Resultado</th>
                </tr>
            </thead>
            <tbody>
                @foreach($historico as $evento)
                    <tr>
                        <td class="texto-suave">@dataCompleta($evento['created_at'])</td>
                        <td class="texto-suave">{{ $evento['ip'] }}</td>
                        <td class="texto-suave">{{ $evento['device_label'] ?? '—' }}</td>
                        <td>
                            @if(!empty($evento['sucesso']))
                                <span class="badge ok">Sucesso</span>
                            @else
                                <span class="badge fail">Falha</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="texto-suave">Nenhum evento registrado.</p>
    @endif
</section>
@endsection

@if($passkeysOk)
@push('scripts')
<script>
(function () {
    const btn = document.getElementById('btnAddPasskey');
    const msg = document.getElementById('passkeyMsg');
    if (!btn || !window.PublicKeyCredential) {
        if (btn) btn.disabled = true;
        if (msg) msg.textContent = 'Este navegador não suporta WebAuthn.';
        return;
    }

    function b64ToBuf(b64) {
        const pad = '='.repeat((4 - (b64.length % 4)) % 4);
        const str = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
        const buf = new ArrayBuffer(str.length);
        const view = new Uint8Array(buf);
        for (let i = 0; i < str.length; i++) view[i] = str.charCodeAt(i);
        return buf;
    }

    function bufToB64(buf) {
        const view = new Uint8Array(buf);
        let str = '';
        for (let i = 0; i < view.length; i++) str += String.fromCharCode(view[i]);
        return btoa(str).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }

    btn.addEventListener('click', async function () {
        btn.disabled = true;
        if (msg) msg.textContent = 'Aguardando o dispositivo…';
        try {
            const optRes = await fetch('{{ route('seguranca.passkeys.register.options') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: '{}',
            });
            const options = await optRes.json();
            options.challenge = b64ToBuf(options.challenge);
            options.user.id = b64ToBuf(options.user.id);

            const cred = await navigator.credentials.create({ publicKey: options });
            const payload = {
                alias: prompt('Nome deste dispositivo', 'Meu dispositivo') || 'Meu dispositivo',
                credential: {
                    id: cred.id,
                    rawId: bufToB64(cred.rawId),
                    type: cred.type,
                    response: {
                        clientDataJSON: bufToB64(cred.response.clientDataJSON),
                        attestationObject: bufToB64(cred.response.attestationObject),
                    },
                    transports: cred.response.getTransports ? cred.response.getTransports() : [],
                },
            };

            const verifyRes = await fetch('{{ route('seguranca.passkeys.register.verify') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });
            const result = await verifyRes.json();
            if (!verifyRes.ok || !result.success) {
                throw new Error(result.message || 'Falha ao registrar.');
            }
            window.location.reload();
        } catch (err) {
            if (msg) msg.textContent = err.message || 'Não foi possível registrar a passkey.';
            btn.disabled = false;
        }
    });
})();
</script>
@endpush
@endif
