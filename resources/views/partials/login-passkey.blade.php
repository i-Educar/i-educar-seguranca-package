{{-- Passkey: em dispositivos com autenticador de plataforma, prioriza e oculta matrícula/senha. --}}
@if((bool) config('seguranca.passkeys.enabled', true))
    <style>
        .login-actions button.passkey {
            flex: 1 1 140px; margin: 0; min-height: 46px; box-sizing: border-box;
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            border-radius: 10px; font-size: 14px; font-weight: 700; line-height: 1;
            padding: 12px 16px; cursor: pointer;
            background: #fff; border: 1px solid #cbd5e1; color: #0f172a;
        }
        .login-actions button.passkey:hover:not(:disabled) { background: #f8fafc; border-color: #94a3b8; }
        .login-actions button.passkey:disabled { opacity: .65; cursor: not-allowed; }
        .login-actions button.passkey .fa { color: #0a9f3a; }

        /* Modo passkey-primeiro: botão principal */
        body.login-passkey-first .login-actions button.passkey {
            flex: 1 1 100%;
            width: 100%;
            background: #0a9f3a !important;
            border-color: #0a9f3a !important;
            color: #fff !important;
            order: -2;
        }
        body.login-passkey-first .login-actions button.passkey .fa { color: #fff !important; }
        body.login-passkey-first .login-actions button.passkey:hover:not(:disabled) {
            background: #088532 !important;
            border-color: #088532 !important;
        }
        body.login-passkey-first .login-actions #form-login-submit,
        body.login-passkey-first .login-credenciais-ocultaveis {
            display: none !important;
        }
        body.login-passkey-first .login-form-kicker { display: none; }
        body.login-passkey-first:not(.login-senha-aberta) .login-form-head h2::after { content: none; }

        #btn-abrir-login-senha {
            flex: 1 1 100%;
            width: 100%;
            order: 10;
            margin: 4px 0 0;
            min-height: 42px;
            box-sizing: border-box;
            display: none;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 0;
            background: transparent;
            color: #475569;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: underline;
            text-underline-offset: 3px;
            padding: 8px 4px;
        }
        #btn-abrir-login-senha:hover { color: #0f172a; }
        body.login-passkey-first #btn-abrir-login-senha { display: inline-flex; }
        body.login-passkey-first.login-senha-aberta #btn-abrir-login-senha { display: none; }
        body.login-passkey-first.login-senha-aberta .login-actions #form-login-submit,
        body.login-passkey-first.login-senha-aberta .login-credenciais-ocultaveis {
            display: revert !important;
        }
        body.login-passkey-first.login-senha-aberta .login-actions #form-login-submit {
            display: inline-flex !important;
        }
        body.login-passkey-first.login-senha-aberta .login-actions button.passkey {
            flex: 1 1 140px;
            width: auto;
            background: #fff !important;
            border: 1px solid #cbd5e1 !important;
            color: #0f172a !important;
            order: 0;
        }
        body.login-passkey-first.login-senha-aberta .login-actions button.passkey .fa { color: #0a9f3a !important; }

        .login-passkey-msg { flex: 1 1 100%; margin: 4px 0 0; font-size: 12px; line-height: 1.35; color: #64748b; order: 5; }
        .login-passkey-msg.is-erro { color: #b42318; }
    </style>
    <button
        type="button"
        id="btn-login-passkey"
        class="passkey"
        hidden
        aria-hidden="true"
        data-options-url="{{ route('seguranca.passkeys.login.options') }}"
        data-verify-url="{{ route('seguranca.passkeys.login.verify') }}"
        data-csrf="{{ csrf_token() }}"
        data-abrir-senha="{{ ($errors->any() || old('login')) ? '1' : '0' }}"
    >
        <i class="fa fa-fingerprint" aria-hidden="true"></i>
        <span>Entrar com Passkey</span>
    </button>
    <button type="button" id="btn-abrir-login-senha" hidden aria-controls="form-login">
        Usar matrícula e senha
    </button>
    <p id="login-passkey-msg" class="login-passkey-msg" hidden role="status"></p>

    <script>
    (function () {
        var btn = document.getElementById('btn-login-passkey');
        var msg = document.getElementById('login-passkey-msg');
        var btnSenha = document.getElementById('btn-abrir-login-senha');
        if (!btn) return;

        function suportado() {
            return !!(window.PublicKeyCredential && navigator.credentials && typeof navigator.credentials.get === 'function');
        }

        function marcarOcultaveis() {
            var form = document.getElementById('form-login');
            if (!form || form.getAttribute('data-passkey-wrap') === '1') return;
            form.setAttribute('data-passkey-wrap', '1');

            var nodes = [];
            var login = document.getElementById('login');
            var password = document.getElementById('password');
            var eye = document.getElementById('eye');
            var labels = form.querySelectorAll('label[for="login"], label[for="password"]');
            var pwdField = form.querySelector('.password-field');
            var hint = form.querySelector('.login-form-hint');
            var remember = form.querySelector('.remember');

            labels.forEach(function (el) { nodes.push(el); });
            if (login) nodes.push(login);
            if (pwdField) {
                nodes.push(pwdField);
            } else {
                if (password) nodes.push(password);
                if (eye) nodes.push(eye);
            }
            if (hint) nodes.push(hint);
            if (remember) nodes.push(remember);

            nodes.forEach(function (el) {
                if (el && el.classList) el.classList.add('login-credenciais-ocultaveis');
            });
        }

        function atualizarCopy(passkeyFirst, senhaAberta) {
            var kicker = document.querySelector('.login-form-kicker');
            var h2 = document.querySelector('.login-form-head h2');
            var lead = document.querySelector('.login-form-lead');
            if (!h2) return;
            if (!h2.getAttribute('data-copy-orig')) {
                h2.setAttribute('data-copy-orig', h2.textContent || '');
                if (kicker) kicker.setAttribute('data-copy-orig', kicker.textContent || '');
                if (lead) lead.setAttribute('data-copy-orig', lead.textContent || '');
            }
            if (passkeyFirst && !senhaAberta) {
                if (kicker) kicker.textContent = 'Acesso rápido';
                h2.textContent = 'Entrar com Passkey';
                if (lead) lead.textContent = 'Use a biometria ou a chave deste dispositivo. Matrícula e senha ficam disponíveis abaixo.';
            } else {
                if (kicker) kicker.textContent = kicker.getAttribute('data-copy-orig') || 'Credenciais';
                h2.textContent = h2.getAttribute('data-copy-orig') || 'Acesse sua conta';
                if (lead) lead.textContent = lead.getAttribute('data-copy-orig') || '';
            }
        }

        function priorizarPasskey() {
            marcarOcultaveis();
            document.body.classList.add('login-passkey-first');
            document.body.classList.remove('login-senha-aberta');
            btn.hidden = false;
            btn.setAttribute('aria-hidden', 'false');
            if (btnSenha) {
                btnSenha.hidden = false;
                btnSenha.setAttribute('aria-expanded', 'false');
            }
            atualizarCopy(true, false);
            // Passkey como ação principal: tira autofocus do campo oculto.
            var loginEl = document.getElementById('login');
            if (loginEl) loginEl.removeAttribute('autofocus');
            try { btn.focus({ preventScroll: true }); } catch (e) { /* ignore */ }
        }

        function abrirSenha() {
            document.body.classList.add('login-senha-aberta');
            if (btnSenha) btnSenha.setAttribute('aria-expanded', 'true');
            atualizarCopy(true, true);
            var loginEl = document.getElementById('login');
            if (loginEl) {
                try { loginEl.focus(); } catch (e) { /* ignore */ }
            }
        }

        function mostrarBotaoSomente() {
            btn.hidden = false;
            btn.setAttribute('aria-hidden', 'false');
        }

        function setMsg(texto, erro) {
            if (!msg) return;
            msg.hidden = !texto;
            msg.textContent = texto || '';
            msg.classList.toggle('is-erro', !!erro);
        }

        function b64ToBuf(b64) {
            var s = String(b64 || '').replace(/-/g, '+').replace(/_/g, '/');
            var pad = '='.repeat((4 - (s.length % 4)) % 4);
            var str = atob(s + pad);
            var buf = new ArrayBuffer(str.length);
            var view = new Uint8Array(buf);
            for (var i = 0; i < str.length; i++) view[i] = str.charCodeAt(i);
            return buf;
        }

        function bufToB64(buf) {
            var view = new Uint8Array(buf);
            var str = '';
            for (var i = 0; i < view.length; i++) str += String.fromCharCode(view[i]);
            return btoa(str).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        }

        function decodeAllowCredentials(list) {
            if (!Array.isArray(list)) return undefined;
            return list.map(function (c) {
                var item = { type: c.type || 'public-key', id: b64ToBuf(c.id) };
                if (Array.isArray(c.transports) && c.transports.length) item.transports = c.transports;
                return item;
            });
        }

        if (!suportado()) return;

        // Dispositivo com autenticador de plataforma (Face ID, Touch ID, Windows Hello…).
        var ready = Promise.resolve(true);
        if (typeof PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable === 'function') {
            ready = PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable().catch(function () { return true; });
        }
        ready.then(function (ok) {
            if (ok === false) {
                // WebAuthn genérico sem plataforma: mostra botão, mantém formulário visível.
                mostrarBotaoSomente();
                return;
            }
            priorizarPasskey();
            // Após erro de senha / old input: já abre matrícula/senha.
            if (btn.getAttribute('data-abrir-senha') === '1') {
                abrirSenha();
            }
        });

        if (btnSenha) {
            btnSenha.addEventListener('click', function () {
                abrirSenha();
            });
        }

        btn.addEventListener('click', async function () {
            var loginEl = document.getElementById('login');
            var username = loginEl ? String(loginEl.value || '').trim() : '';
            btn.disabled = true;
            setMsg('Aguardando o dispositivo…', false);
            try {
                var optRes = await fetch(btn.getAttribute('data-options-url'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': btn.getAttribute('data-csrf') || '',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ username: username }),
                });
                var options = await optRes.json();
                if (!optRes.ok) {
                    throw new Error(options.message || 'Não foi possível iniciar a passkey.');
                }

                var publicKey = {
                    challenge: b64ToBuf(options.challenge),
                    rpId: options.rpId,
                    timeout: options.timeout || 60000,
                    userVerification: options.userVerification || 'preferred',
                };
                var allow = decodeAllowCredentials(options.allowCredentials);
                if (allow && allow.length) publicKey.allowCredentials = allow;

                var assertion = await navigator.credentials.get({ publicKey: publicKey });
                if (!assertion) throw new Error('Autenticação cancelada.');

                var payload = {
                    username: username,
                    credential: {
                        id: assertion.id,
                        rawId: bufToB64(assertion.rawId),
                        type: assertion.type,
                        response: {
                            clientDataJSON: bufToB64(assertion.response.clientDataJSON),
                            authenticatorData: bufToB64(assertion.response.authenticatorData),
                            signature: bufToB64(assertion.response.signature),
                            userHandle: assertion.response.userHandle
                                ? bufToB64(assertion.response.userHandle)
                                : null,
                        },
                    },
                };

                var verifyRes = await fetch(btn.getAttribute('data-verify-url'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': btn.getAttribute('data-csrf') || '',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload),
                });
                var result = await verifyRes.json();
                if (!verifyRes.ok || !result.success) {
                    throw new Error(result.message || 'Passkey não reconhecida.');
                }
                setMsg('Acesso liberado…', false);
                window.location.href = result.redirect || '/painel';
            } catch (err) {
                var texto = (err && err.name === 'NotAllowedError')
                    ? 'Autenticação cancelada ou bloqueada pelo dispositivo.'
                    : ((err && err.message) || 'Não foi possível entrar com passkey.');
                setMsg(texto, true);
                btn.disabled = false;
            }
        });
    })();
    </script>
@endif
