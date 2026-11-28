@extends('seguranca::layout')

@section('titulo', 'Configurar MFA')
@section('titulo-tela', 'Autenticação MFA')
@section('icone-tela', 'fa-mobile')
@section('lead', 'Configure um autenticador TOTP para proteger o login.')

@section('acoes-topo')
    <a class="botao claro sm icone" href="{{ route('seguranca.minha.index') }}" title="Minha segurança" aria-label="Minha segurança"><i aria-hidden="true" class="fa fa-arrow-left"></i></a>
@endsection

@section('conteudo')
<section class="bloco">
    @if(empty($data['confirmed']))
        <h2>1. Escaneie o QR Code</h2>
        <p class="lead-bloco">Use Google Authenticator, Microsoft Authenticator ou Authy.</p>
        <div class="qr-code">{!! $qrCode !!}</div>

        <h2>Ou digite a chave manualmente</h2>
        <div class="recovery-codes" style="text-align:center;margin-bottom:16px">
            <code>{{ $data['secret'] }}</code>
        </div>

        <h2>2. Confirme com o código de 6 dígitos</h2>
        <form method="POST" action="{{ route('seguranca.minha.mfa.confirmar') }}">
            @csrf
            <div class="form-grid" style="max-width:220px">
                <label>Código
                    <input type="text" name="codigo" maxlength="6" pattern="[0-9]{6}" required autofocus placeholder="000000" autocomplete="one-time-code">
                </label>
            </div>
            <div class="acoes-linha">
                <button type="submit" class="botao"><i class="fa fa-check"></i> Confirmar e ativar</button>
                <a href="{{ route('seguranca.minha.index') }}" class="botao claro">Cancelar</a>
            </div>
        </form>
    @else
        <h2>MFA ativo</h2>
        <p class="flash ok"><i class="fa fa-check-circle"></i> Autenticação de dois fatores está ativa.</p>

        <h2 style="margin-top:16px">Códigos de recuperação</h2>
        <p class="lead-bloco">Use se perder o autenticador. Cada código vale uma vez.</p>
        <div class="recovery-codes">
            @forelse($recoveryCodes as $code)
                <code>{{ $code }}</code>
            @empty
                <p class="texto-suave">Nenhum código disponível. Gere novos abaixo.</p>
            @endforelse
        </div>
        <div class="acoes-linha">
            <form method="POST" action="{{ route('seguranca.minha.mfa.recovery') }}">
                @csrf
                <button type="submit" class="botao"><i class="fa fa-refresh"></i> Gerar novos códigos</button>
            </form>
            <a href="{{ route('seguranca.minha.index') }}" class="botao claro">Voltar</a>
        </div>
    @endif
</section>
@endsection
