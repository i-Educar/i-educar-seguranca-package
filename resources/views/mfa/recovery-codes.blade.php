@extends('seguranca::layout')

@section('titulo', 'Códigos de recuperação')
@section('titulo-tela', 'Novos códigos de recuperação')
@section('icone-tela', 'fa-key')
@section('lead', 'Os códigos anteriores foram invalidados. Guarde estes em local seguro.')

@section('acoes-topo')
    <a class="botao claro sm icone" href="{{ route('seguranca.minha.mfa') }}" title="MFA" aria-label="MFA"><i aria-hidden="true" class="fa fa-arrow-left"></i></a>
@endsection

@section('conteudo')
<section class="bloco">
    <p class="flash erro" style="background:#fff6e8;color:var(--ambar)">
        <i class="fa fa-exclamation-triangle"></i> Guarde estes códigos agora. Cada um pode ser usado apenas uma vez.
    </p>
    <div class="recovery-codes">
        @foreach($recoveryCodes as $code)
            <code>{{ $code }}</code>
        @endforeach
    </div>
    <div class="acoes-linha">
        <button type="button" onclick="window.print()" class="botao claro"><i class="fa fa-print"></i> Imprimir</button>
        <a href="{{ route('seguranca.minha.index') }}" class="botao"><i class="fa fa-arrow-left"></i> Voltar</a>
    </div>
</section>
@endsection
