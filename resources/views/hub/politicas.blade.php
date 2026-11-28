@extends('seguranca::layout')

@section('titulo', 'Políticas de Senha')
@section('titulo-tela', 'Políticas de Senha')
@section('icone-tela', 'fa-key')
@section('lead', 'Regras aplicadas a todos os usuários do município na troca e criação de senha.')

@section('acoes-topo')
    <a class="botao claro sm icone" href="{{ route('seguranca.hub') }}" title="Painel" aria-label="Painel"><i aria-hidden="true" class="fa fa-arrow-left"></i></a>
@endsection

@section('conteudo')
<section class="aviso-portal">
    <p><strong>O que muda.</strong> Comprimento, complexidade, reutilização, validade e bloqueio por tentativas. Alterações valem nas próximas trocas de senha.</p>
</section>

<section class="bloco">
    <h2><i class="fa fa-pencil"></i> Configurar política</h2>
    <form method="POST" action="{{ route('seguranca.hub.politicas.salvar') }}">
        @csrf
        <div class="form-grid">
            <label>Comprimento mínimo
                <input type="number" name="min_length" value="{{ old('min_length', $politica['min_length']) }}" min="4" max="128" required>
            </label>
            <label>Histórico (impedir reutilização)
                <input type="number" name="history_count" value="{{ old('history_count', $politica['history_count']) }}" min="0" max="20" required>
            </label>
            <label>Idade máxima (dias, 0 = sem limite)
                <input type="number" name="max_age_days" value="{{ old('max_age_days', $politica['max_age_days']) }}" min="0" max="365" required>
            </label>
            <label>Tentativas antes do bloqueio
                <input type="number" name="lockout_attempts" value="{{ old('lockout_attempts', $politica['lockout_attempts']) }}" min="3" max="20" required>
            </label>
            <label>Duração do bloqueio (minutos)
                <input type="number" name="lockout_minutes" value="{{ old('lockout_minutes', $politica['lockout_minutes']) }}" min="5" max="120" required>
            </label>
        </div>

        <div style="margin-top:14px;display:grid;gap:10px">
            <label class="check">
                <input type="checkbox" name="require_upper" value="1" {{ old('require_upper', $politica['require_upper']) ? 'checked' : '' }}>
                Exigir letra maiúscula
            </label>
            <label class="check">
                <input type="checkbox" name="require_lower" value="1" {{ old('require_lower', $politica['require_lower']) ? 'checked' : '' }}>
                Exigir letra minúscula
            </label>
            <label class="check">
                <input type="checkbox" name="require_number" value="1" {{ old('require_number', $politica['require_number']) ? 'checked' : '' }}>
                Exigir número
            </label>
            <label class="check">
                <input type="checkbox" name="require_symbol" value="1" {{ old('require_symbol', $politica['require_symbol']) ? 'checked' : '' }}>
                Exigir caractere especial
            </label>
        </div>

        <div class="acoes-linha">
            <button type="submit" class="botao"><i class="fa fa-save"></i> Salvar política</button>
            <a href="{{ route('seguranca.hub') }}" class="botao claro">Cancelar</a>
        </div>
    </form>
</section>
@endsection
