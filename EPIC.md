# EPIC — Pacote Segurança (Buriti)

**Versão:** 0.1.0  
**Status:** PoC  
**Alvo:** i-Educar 2.12

---

## Objetivo

Prover autenticação avançada (MFA TOTP, Passkeys), políticas de senha robustas, gestão de sessões/dispositivos e auditoria de login para o i-Educar.

---

## Escopo

### Incluído

1. **Políticas de senha** configuráveis no hub admin
2. **MFA TOTP** com Google2FA + QR Code (Bacon)
3. **Recovery codes** para recuperação de MFA
4. **Passkeys/WebAuthn** (implementação básica/demo)
5. **Sessões e dispositivos** rastreados com revogação
6. **Histórico de login** (últimos 30) com IP/UA
7. **Limite de sessões simultâneas** com remoção das mais antigas
8. **MFA challenge** pós-login (bloqueia até verificar código)
9. **Menu e ACL** (processos 882100-882105)
10. **Integração** com `CatalogoModulos`, `DiretivasModulos`, `UserDashboardService`

### Não Incluído (fora do escopo PoC)

- WebAuthn completo com lib robusta (opcional)
- Mobile push notifications
- Login sem senha (passwordless) completo
- Integração com SSO externo (OAuth2/SAML)
- Alertas de novo dispositivo por e-mail
- Geolocalização de IPs

---

## Arquitetura

### Schema PostgreSQL: `seguranca`

- **politica_senha** — singleton de configuração
- **historico_senha** — hash das N senhas anteriores por usuário
- **mfa_totp** — secret criptografado + recovery codes JSON
- **webauthn_credential** — credenciais de passkeys
- **sessao_dispositivo** — sessões ativas com IP/UA/device_label
- **login_evento** — auditoria de tentativas de login

### Services

- `PoliticaSenhaService` — validação e histórico
- `TotpService` — geração de secret, QR, verificação de código
- `PasskeyService` — registro/verificação de passkeys (básico)
- `SessaoDispositivoService` — rastreamento e revogação
- `LoginAuditoriaService` — registro de eventos

### Controllers

- `HubController` — admin `/seguranca` (políticas, stats)
- `MinhaSegurancaController` — `/seguranca/minha` (usuário)
- `MfaChallengeController` — challenge pós-login
- `PasskeyController` — API JSON para WebAuthn
- `SessaoController` — listar/revogar sessões

### Listeners

- `RegistrarLoginSeguranca` — ao `Login` event: se MFA ativo, bloqueia; senão registra sessão

---

## Fluxo MFA

1. Usuário faz login (credenciais OK)
2. `RegistrarLoginSeguranca` verifica se MFA ativo
3. Se SIM: `Auth::logout()`, salva `session('mfa.pending_user_id')`, redireciona `/seguranca/mfa/desafio`
4. Usuário digita código TOTP ou recovery code
5. `MfaChallengeController` verifica e completa login com `Auth::login()`

---

## Integrações no App

### 1. CatalogoModulos.php

Adicionar entry:

```php
[
    'id' => 'seguranca',
    'tr' => 'Segurança',
    'nome' => 'Segurança',
    'composer' => 'buriti/i-educar-seguranca-package',
    'nivel' => 'obrigatorio',
    'provider' => 'iEducar\\Packages\\BuritiSeguranca\\Providers\\SegurancaServiceProvider',
    'path' => 'packages/buriti/i-educar-seguranca-package',
    'schemas' => ['seguranca'],
    'processos' => [882100, 882101, 882102, 882103, 882104, 882105],
    'comandos' => [],
    'rotas' => ['/seguranca', '/seguranca/minha', '/seguranca/mfa/desafio'],
    'admin_url' => '/seguranca',
    'cor' => '#7f1d1d',
    'icone' => 'fa-shield',
]
```

### 2. DiretivasModulos.php

```php
'seguranca' => [
    'diretivas' => [
        self::ativo(),
    ],
    'impactos_desativar' => [
        'MFA, passkeys e políticas de senha ficam inativos.',
    ],
    'fluxos_comprometidos' => [],
    'bloqueavel' => true,
    'prefixos_rota' => ['seguranca'],
]
```

### 3. UserDashboardService.php

No método `metaJornadaModulo()`, **antes** da regra `configurações` (ordem 190):

```php
// ORDEM 191 — Segurança (antes de Configurações)
if (class_exists(\iEducar\Packages\BuritiSeguranca\Providers\SegurancaServiceProvider::class)) {
    $rules[] = [
        'ordem' => 191,
        'needles' => [
            'tt' => ['segurança', 'seguranca'],
            'uu' => ['seguranca'],
        ],
        'match' => [
            'titulo' => 'Segurança',
            'descricao' => 'MFA, passkeys e políticas de senha',
            'icone' => 'fa-shield',
            'cor' => '#7f1d1d',
            'url' => '/seguranca',
            'acao' => 'Abrir segurança',
            'jornada' => 'sistema',
        ],
    ];
}
```

No método `perfil()`, adicionar link:

```php
if (class_exists(\iEducar\Packages\BuritiSeguranca\Providers\SegurancaServiceProvider::class)) {
    $links[] = [
        'titulo' => 'Segurança',
        'url' => '/seguranca/minha',
        'icone' => 'fa-shield',
    ];
}
```

### 4. composer.json (root)

```json
"autoload": {
    "psr-4": {
        "iEducar\\Packages\\BuritiSeguranca\\": "packages/buriti/i-educar-seguranca-package/src/"
    }
}
```

### 5. plug-and-play.json

```json
{
    "require": {
        "buriti/i-educar-seguranca-package": "@dev"
    },
    "repositories": [
        {
            "type": "path",
            "url": "packages/buriti/i-educar-seguranca-package",
            "symlink": true
        }
    ]
}
```

### 6. Hook Política de Senha (opcional)

Em `App\Services\ValidateUserPasswordService`:

```php
use iEducar\Packages\BuritiSeguranca\Services\PoliticaSenhaService;

public function validate(string $password, int $userId): array
{
    $erros = []; // validação legado
    
    if (class_exists(PoliticaSenhaService::class)) {
        $service = app(PoliticaSenhaService::class);
        $erros = array_merge($erros, $service->validarSenha($password, $userId));
    }
    
    return $erros;
}
```

---

## Dependências Composer

- `pragmarx/google2fa` ^8.0
- `bacon/bacon-qr-code` ^3.0
- `jenssegers/agent` (já no app) — parse de User-Agent

---

## Roadmap Futuro

- [ ] WebAuthn completo com `web-auth/webauthn-lib`
- [ ] Alertas de novo dispositivo por e-mail
- [ ] Login sem senha (passwordless)
- [ ] Geolocalização de IPs (MaxMind GeoIP)
- [ ] Auditoria exportável (CSV/PDF)
- [ ] Integração com SSO externo (OAuth2/OIDC)

---

## Revisão

- **Autor:** Buriti  
- **Data:** 2026-11-26  
- **Próxima revisão:** Após PoC em homologação
