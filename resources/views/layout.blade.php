<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Segurança') — i-Educar</title>
    <link rel="stylesheet" href="{{ url('/intranet/styles/font-awesome.css') }}">
    <style>
        :root {
            --cor: {{ $identidade['cor'] ?? '#7f1d1d' }};
            --destaque: {{ $identidade['destaque'] ?? '#991b1b' }};
            --clara: {{ $identidade['clara'] ?? '#fdeceb' }};
            --nav: #1a1212; --nav-texto: #f3e8e8; --fundo: #f3f1f1;
            --tinta: #1a242b; --suave: #5b6b76; --linha: #d9d0d0;
            --ok: #17663f; --ok-fundo: #e5f6ec; --erro: #9b2c2c; --erro-fundo: #fdeceb;
            --ambar: #b86e00; --info: #1d4ed8; --info-fundo: #eff6ff;
            --superficie: #fff; --cor-tela: var(--cor);
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Segoe UI", sans-serif; font-size: 14px; color: var(--tinta);
            background: radial-gradient(900px 360px at 8% -8%, color-mix(in srgb, var(--clara) 80%, transparent), transparent 55%), linear-gradient(180deg, #f8f4f4, var(--fundo)); }
        .app { display: flex; min-height: 100vh; }
        .lateral { width: 248px; flex: none; background: linear-gradient(180deg, color-mix(in srgb, var(--cor) 42%, #1a1212), var(--nav)); color: var(--nav-texto); }
        .marca { display: flex; align-items: center; justify-content: center; color: #fff; text-decoration: none; padding: 14px; border-bottom: 1px solid rgba(255,255,255,.08); }
        .icone { width: 40px; height: 40px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center;
            background: linear-gradient(145deg, var(--destaque), var(--cor)); color: #fff; box-shadow: 0 8px 18px color-mix(in srgb, var(--cor) 35%, transparent); }
        .modulo { padding: 8px 10px; }
        .modulo-nome { width: 100%; display: flex; margin: 0; padding: 8px; color: #c4a4a4; font-size: 11px; letter-spacing: .08em; text-transform: uppercase; font-weight: 700; }
        .modulo a { display: flex; align-items: center; gap: 10px; color: var(--nav-texto); text-decoration: none; border-radius: 10px; padding: 8px 10px; }
        .modulo a i { width: 18px; text-align: center; }
        .modulo a:hover { background: color-mix(in srgb, var(--cor) 42%, rgba(255,255,255,.08)); color: #fff; }
        .modulo a.ativo { background: color-mix(in srgb, var(--cor) 68%, #0a0606); color: #fff; font-weight: 700; box-shadow: inset 3px 0 0 var(--destaque); }
        .miolo { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        main { padding: 18px 20px 28px; flex: 1; }
        .cabeca-tela { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin: -18px -20px 16px; padding: 14px 16px 14px 20px;
            background: linear-gradient(120deg, color-mix(in srgb, var(--clara) 70%, #fff), #fff 55%); border-bottom: 1px solid var(--linha); border-left: 4px solid var(--cor-tela); }
        .identidade-tela { display: flex; align-items: center; gap: 12px; }
        .marca-tela { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; background: linear-gradient(145deg, var(--destaque), var(--cor-tela)); color: #fff; font-size: 18px; box-shadow: 0 10px 20px color-mix(in srgb, var(--cor-tela) 28%, transparent); }
        .cabeca-tela h1 { margin: 0; font-size: 1.25rem; }
        .cabeca-tela .lead { margin: 2px 0 0; color: var(--suave); }
        .acoes-tela { display: flex; flex-wrap: wrap; gap: 8px; margin-left: auto; }
        .botao { display: inline-flex; align-items: center; gap: 8px; background: var(--cor-tela); color: #fff; border: 0; border-radius: 10px; padding: 8px 12px; font: inherit; text-decoration: none; cursor: pointer; }
        .botao.claro { background: #fff; color: var(--cor-tela); border: 1px solid color-mix(in srgb, var(--cor-tela) 35%, var(--linha)); }
        .botao.perigo { background: var(--erro); }
        .botao.sm { padding: 6px 10px; font-size: .85rem; }
        .flash { border-radius: 12px; padding: 12px 14px; margin: 0 0 16px; }
        .flash.ok { background: var(--ok-fundo); color: var(--ok); }
        .flash.erro { background: var(--erro-fundo); color: var(--erro); }
        .bloco { background: #fff; border: 1px solid var(--linha); border-radius: 14px; padding: 14px 16px; margin: 0 0 12px; border-top: 3px solid var(--cor-tela); box-shadow: 0 10px 24px rgba(21,34,43,.04); }
        .bloco h2 { margin: 0 0 10px; display: flex; align-items: center; gap: 8px; font-size: 1.05rem; }
        .bloco .lead-bloco { margin: -4px 0 14px; color: var(--suave); }
        .numeros { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 12px; margin: 0 0 16px; }
        .numeros article { --tom: var(--cor-tela); background: #fff; border: 1px solid color-mix(in srgb, var(--tom) 30%, var(--linha)); border-top: 3px solid var(--tom); border-radius: 14px; padding: 14px; }
        .numeros article.ok { --tom: var(--ok); }
        .numeros article.info { --tom: var(--info); }
        .numeros article.warn { --tom: var(--ambar); }
        .numeros .kpi-ico { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; margin: 0 0 8px; background: color-mix(in srgb, var(--tom) 12%, #fff); color: var(--tom); }
        .numeros span { display: block; color: var(--suave); font-size: .75rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .numeros strong { font-size: 1.4rem; letter-spacing: -.03em; font-variant-numeric: tabular-nums; }
        .atalhos { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px; }
        .atalhos a { display: grid; grid-template-columns: 42px 1fr; gap: 10px; align-items: start; min-height: 72px; padding: 10px 12px; border: 1px solid var(--linha); border-radius: 14px; text-decoration: none; color: var(--tinta); background: linear-gradient(180deg, color-mix(in srgb, var(--clara) 55%, #fff), #fff); font-weight: 700; }
        .atalhos a i { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; color: #fff; background: var(--destaque); }
        .atalhos a small { display: block; font-weight: 500; color: var(--suave); margin-top: 2px; }
        .atalhos a:hover { border-color: var(--destaque); transform: translateY(-1px); }
        .badge { display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; border-radius: 999px; font-size: .75rem; font-weight: 700; }
        .badge.ok { background: var(--ok-fundo); color: var(--ok); }
        .badge.warn { background: #fff6e8; color: var(--ambar); }
        .badge.fail { background: var(--erro-fundo); color: var(--erro); }
        .badge.info { background: var(--info-fundo); color: var(--info); }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid var(--linha); vertical-align: top; }
        th { background: var(--clara); color: var(--cor); font-size: .78rem; text-transform: uppercase; letter-spacing: .03em; }
        .aviso-portal { margin: 0 0 14px; padding: 12px 14px; border-radius: 12px; background: color-mix(in srgb, var(--clara) 70%, #fff); border: 1px solid color-mix(in srgb, var(--cor) 22%, var(--linha)); }
        .aviso-portal p { margin: 0; color: var(--suave); font-size: .9rem; max-width: 48rem; line-height: 1.45; }
        .aviso-portal strong { color: var(--tinta); }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; align-items: end; }
        .form-grid label, .campo { display: grid; gap: 4px; font-size: .8rem; font-weight: 700; color: var(--suave); }
        .form-grid input, .form-grid select, .form-grid textarea,
        .campo input, .campo select, .campo textarea {
            min-height: 36px; padding: 6px 8px; border: 1px solid var(--linha); border-radius: 8px; font: inherit; background: #fff; color: var(--tinta); font-weight: 500;
        }
        .check { display: flex; align-items: center; gap: 8px; font-weight: 600; color: var(--tinta); }
        .qr-code { text-align: center; margin: 12px 0; }
        .qr-code svg { max-width: 200px; height: auto; }
        .recovery-codes { background: #f8f4f4; padding: 12px 14px; border-radius: 10px; border: 1px dashed color-mix(in srgb, var(--cor) 30%, var(--linha)); }
        .recovery-codes code { display: block; font-family: ui-monospace, monospace; margin: 4px 0; font-size: .9rem; }
        .acoes-linha { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .texto-suave { color: var(--suave); font-size: .85rem; }
        @media (max-width: 860px) { .lateral { display: none; } }
    </style>
    @includeIf('buriti-ui::estilos')
    @stack('styles')
</head>
<body>
@php
    $grupos = $menuGrupos ?? [];
    $path = '/'.trim(request()->path(), '/');
@endphp
<div class="app">
    <aside class="lateral">
        <a class="marca" href="{{ url('/seguranca') }}" title="{{ $identidade['nome'] ?? 'Segurança' }}">
            <span class="icone"><i class="fa {{ $identidade['icone'] ?? 'fa-shield' }}"></i></span>
        </a>
        @foreach($grupos as $grupo)
            <nav class="modulo">
                <div class="modulo-nome">{{ $grupo['nome'] }}</div>
                @foreach($grupo['itens'] as $item)
                    @php
                        $base = rtrim($item['url'], '/');
                        $ativo = $path === $item['url'] || $path === $base
                            || ($base !== '/seguranca' && str_starts_with($path, $base.'/'));
                    @endphp
                    <a href="{{ url($item['url']) }}" class="{{ $ativo ? 'ativo' : '' }}">
                        <i class="fa {{ $item['icone'] }}"></i> {{ $item['rotulo'] }}
                    </a>
                @endforeach
            </nav>
        @endforeach
    </aside>
    <div class="miolo">
        @php
            $homeModulo = url('/seguranca');
            $nomeModulo = $identidade['nome'] ?? 'Segurança';
            $descricaoModulo = $identidade['descricao'] ?? null;
            $menuGrupos = $menuGrupos ?? ($grupos ?? []);
        @endphp
        @includeIf('buriti-ui::topo')
        <main>
            @if(session('ok') || session('success'))
                <p class="flash ok">{{ session('ok') ?? session('success') }}</p>
            @endif
            @if(session('erro') || session('error'))
                <p class="flash erro">{{ session('erro') ?? session('error') }}</p>
            @endif
            @if(isset($errors) && $errors->any())
                <div class="flash erro">
                    <ul style="margin:0;padding-left:18px">
                        @foreach($errors->all() as $erro)
                            <li>{{ $erro }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <header class="cabeca-tela">
                <div class="identidade-tela">
                    <span class="marca-tela"><i class="fa @yield('icone-tela', $identidade['icone'] ?? 'fa-shield')"></i></span>
                    <div>
                        <h1>@hasSection('titulo-tela')@yield('titulo-tela')@else@yield('migalha', 'Painel')@endif</h1>
                        @hasSection('lead')<p class="lead">@yield('lead')</p>@endif
                    </div>
                </div>
                <div class="acoes-tela">
                    @yield('acoes-topo')
                    @includeWhen(View::exists('buriti-ui::informes-modulo'), 'buriti-ui::informes-modulo')
                </div>
            </header>
            @hasSection('foco')
                @yield('foco')
            @endif
            @yield('conteudo')
        </main>
        @includeIf('buriti-ui::rodape', ['moduloRodape' => 'Segurança'])
    </div>
</div>
@stack('scripts')
</body>
</html>
