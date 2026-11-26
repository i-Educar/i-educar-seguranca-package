<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verificação MFA — i-Educar</title>
    <link rel="stylesheet" href="{{ url('/intranet/styles/font-awesome.css') }}">
    <style>
        :root {
            --cor: #7f1d1d;
            --destaque: #991b1b;
            --clara: #fdeceb;
            --tinta: #1a242b;
            --suave: #5b6b76;
            --linha: #d9d0d0;
            --erro: #9b2c2c;
            --erro-fundo: #fdeceb;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px;
            font-family: "Segoe UI", sans-serif; color: var(--tinta);
            background:
                radial-gradient(700px 280px at 12% -10%, color-mix(in srgb, var(--clara) 85%, transparent), transparent 55%),
                linear-gradient(180deg, #f8f4f4, #f3f1f1);
        }
        .cartao {
            width: 100%; max-width: 420px; background: #fff;
            border: 1px solid var(--linha); border-top: 3px solid var(--cor);
            border-radius: 16px; padding: 28px 24px;
            box-shadow: 0 16px 40px rgba(21, 34, 43, .08);
        }
        .marca {
            width: 56px; height: 56px; margin: 0 auto 14px; border-radius: 16px;
            display: grid; place-items: center; color: #fff; font-size: 22px;
            background: linear-gradient(145deg, var(--destaque), var(--cor));
            box-shadow: 0 10px 20px color-mix(in srgb, var(--cor) 30%, transparent);
        }
        h1 { margin: 0 0 6px; text-align: center; font-size: 1.25rem; }
        .lead { margin: 0 0 20px; text-align: center; color: var(--suave); font-size: .92rem; }
        label { display: grid; gap: 6px; font-size: .8rem; font-weight: 700; color: var(--suave); margin-bottom: 16px; }
        input {
            min-height: 48px; padding: 10px 12px; border: 1px solid var(--linha); border-radius: 10px;
            font: inherit; font-size: 1.15rem; letter-spacing: .28em; text-align: center; font-weight: 700;
        }
        input:focus { outline: none; border-color: var(--cor); box-shadow: 0 0 0 3px color-mix(in srgb, var(--clara) 80%, transparent); }
        .dica { margin: 6px 0 0; font-size: .78rem; letter-spacing: 0; font-weight: 500; color: var(--suave); text-align: center; }
        .botao {
            width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            min-height: 44px; border: 0; border-radius: 10px; background: var(--cor); color: #fff;
            font: inherit; font-weight: 700; cursor: pointer;
        }
        .botao:hover { background: var(--destaque); }
        .erro {
            margin: 0 0 14px; padding: 10px 12px; border-radius: 10px;
            background: var(--erro-fundo); color: var(--erro); font-size: .9rem;
        }
        .rodape { margin: 18px 0 0; text-align: center; font-size: .85rem; color: var(--suave); }
        .rodape a { color: var(--cor); font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
    <div class="cartao">
        <div class="marca"><i class="fa fa-shield"></i></div>
        <h1>Verificação em dois fatores</h1>
        <p class="lead">Digite o código do autenticador ou um código de recuperação.</p>

        @if(isset($errors) && $errors->any())
            <div class="erro"><i class="fa fa-exclamation-circle"></i> {{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('seguranca.mfa.challenge.verify') }}">
            @csrf
            <label>
                Código
                <input type="text" name="codigo" maxlength="12" required autofocus placeholder="000000" autocomplete="one-time-code">
                <span class="dica">6 dígitos do app ou código de recuperação (XXXX-XXXX)</span>
            </label>
            <button type="submit" class="botao"><i class="fa fa-check"></i> Verificar</button>
        </form>

        <p class="rodape">Problemas no acesso? <a href="/login">Voltar ao login</a></p>
    </div>
</body>
</html>
