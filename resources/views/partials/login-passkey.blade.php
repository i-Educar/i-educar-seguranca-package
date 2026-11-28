{{-- Botão de login com Passkey: só aparece se o dispositivo/navegador tiver WebAuthn. --}}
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
        .login-passkey-msg { flex: 1 1 100%; margin: 4px 0 0; font-size: 12px; line-height: 1.35; color: #64748b; }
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
    >
        <i class="fa fa-fingerprint" aria-hidden="true"></i>
        <span>Entrar com Passkey</span>
    </button>
    <p id="login-passkey-msg" class="login-passkey-msg" hidden role="status"></p>

    <script>
    (function () {
        var btn = document.getElementById('btn-login-passkey');
        var msg = document.getElementById('login-passkey-msg');
        if (!btn) return;

        function suportado() {
            return !!(window.PublicKeyCredential && navigator.credentials && typeof navigator.credentials.get === 'function');
        }

        function mostrarBotao() {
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

        // Preferência: só mostra se houver autenticador de plataforma (Face ID, Touch ID, Windows Hello…).
        var ready = Promise.resolve(true);
        if (typeof PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable === 'function') {
            ready = PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable().catch(function () { return true; });
        }
        ready.then(function (ok) {
            if (ok !== false) mostrarBotao();
        });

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
