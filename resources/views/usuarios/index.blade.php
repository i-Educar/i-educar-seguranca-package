@extends('seguranca::layout')

@section('titulo', 'Usuários e acessos')
@section('titulo-tela', 'Usuários e acessos')
@section('icone-tela', 'fa-users')
@section('lead', 'Suspender contas, revogar tokens/API keys e forçar logout. Suspensão de módulos e do município permanece em Configurações.')

@section('acoes-topo')
    <a class="botao claro sm icone" href="{{ route('seguranca.hub') }}" title="Painel" aria-label="Painel"><i aria-hidden="true" class="fa fa-arrow-left"></i></a>
    <a class="botao claro sm icone" href="{{ url('/intranet/educar_usuario_lst.php') }}" title="Cadastro completo" aria-label="Cadastro completo"><i aria-hidden="true" class="fa fa-external-link"></i></a>
@endsection

@section('conteudo')
<section class="aviso-portal">
    <p><strong>Camada de risco.</strong> Suspender um usuário desativa a conta, revoga tokens Sanctum/apps, encerra sessões web e remove passkeys. Módulo Buriti e cidade/tenant continuam em <a href="{{ url('/configuracoes/modulos') }}">/configuracoes/modulos</a> e Configurações gerais.</p>
</section>

<div class="numeros">
    <article class="ok">
        <div class="kpi-ico"><i class="fa fa-check"></i></div>
        <span>Ativos</span>
        <strong>{{ $stats['ativos'] }}</strong>
    </article>
    <article class="warn">
        <div class="kpi-ico"><i class="fa fa-ban"></i></div>
        <span>Suspensos</span>
        <strong>{{ $stats['suspensos'] }}</strong>
    </article>
</div>

<section class="bloco">
    <h2><i class="fa fa-search"></i> Buscar</h2>
    <form method="GET" action="{{ route('seguranca.usuarios.index') }}" class="form-grid">
        <label>Nome, login ou e-mail
            <input type="search" name="q" value="{{ $q }}" placeholder="Digite para filtrar">
        </label>
        <label>Status
            <select name="status">
                <option value="todos" @selected($filtro === 'todos')>Todos</option>
                <option value="ativos" @selected($filtro === 'ativos')>Ativos</option>
                <option value="suspensos" @selected($filtro === 'suspensos')>Suspensos</option>
            </select>
        </label>
        <div>
            <button type="submit" class="botao"><i class="fa fa-search"></i> Filtrar</button>
        </div>
    </form>
</section>

<section class="bloco">
    <h2><i class="fa fa-list"></i> Contas (até 100)</h2>
    @if(count($usuarios) === 0)
        <p class="texto-suave">Nenhum usuário encontrado.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Login</th>
                    <th>Tipo</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($usuarios as $u)
                    <tr>
                        <td>
                            <strong>{{ $u['nome'] }}</strong>
                            @if($u['email'] !== '')
                                <br><span class="texto-suave">{{ $u['email'] }}</span>
                            @endif
                        </td>
                        <td>{{ $u['login'] }}</td>
                        <td class="texto-suave">{{ $u['tipo'] }}</td>
                        <td>
                            @if($u['ativo'])
                                <span class="badge ok">Ativo</span>
                            @else
                                <span class="badge fail">Suspenso</span>
                                @if($u['motivo'] !== '')
                                    <br><span class="texto-suave">{{ $u['motivo'] }}</span>
                                @endif
                            @endif
                        </td>
                        <td>
                            <a class="botao sm claro" href="{{ route('seguranca.usuarios.show', $u['id']) }}">
                                <i class="fa fa-shield"></i> Governança
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
@endsection
