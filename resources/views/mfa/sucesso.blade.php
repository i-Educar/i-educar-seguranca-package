@extends('seguranca::layout')

@section('titulo', 'MFA configurado')
@section('titulo-tela', 'MFA ativado')
@section('icone-tela', 'fa-check-circle')
@section('lead', 'Guarde os códigos de recuperação agora — eles não serão mostrados de novo.')

@section('conteudo')
<section class="bloco" style="text-align:center">
    <p class="flash ok"><i class="fa fa-check-circle"></i> Autenticação em dois fatores ativada.</p>
    <p class="texto-suave">Salve ou imprima os códigos abaixo.</p>

    <div class="recovery-codes" style="text-align:left;margin:16px auto;max-width:360px">
        @foreach($recoveryCodes as $code)
            <code>{{ $code }}</code>
        @endforeach
    </div>

    <p class="flash erro" style="text-align:left;background:#fff6e8;color:var(--ambar)">
        <i class="fa fa-exclamation-triangle"></i> Os códigos anteriores (se houver) foram invalidados.
    </p>

    <div class="acoes-linha" style="justify-content:center">
        <button type="button" onclick="window.print()" class="botao claro"><i class="fa fa-print"></i> Imprimir</button>
        <a href="{{ route('seguranca.minha.index') }}" class="botao"><i class="fa fa-check"></i> Concluir</a>
    </div>
</section>
@endsection
