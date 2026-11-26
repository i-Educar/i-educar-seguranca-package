# Pacote Segurança — i-Educar 2.12

Pacote Buriti de **Segurança e Autenticação Avançada** para o i-Educar.

## Funcionalidades

- ✅ **Políticas de senha** configuráveis (comprimento, complexidade, histórico)
- ✅ **MFA/TOTP** com apps autenticadores (Google Authenticator, etc)
- ✅ **Recovery codes** para MFA
- ✅ **Passkeys/WebAuthn** (Face ID, Touch ID, Windows Hello) — suporte básico
- ✅ **Gestão de sessões** e dispositivos conectados
- ✅ **Histórico de logins** com auditoria de IP/dispositivo
- ✅ **Limite de sessões simultâneas** com revogação automática
- ✅ **MFA challenge** pós-login

## Instalação

1. O pacote já está em `packages/buriti/i-educar-seguranca-package`
2. Registrar no autoload do app (ver seção Integração)
3. Rodar migrations:
   ```bash
   php artisan migrate --path=packages/buriti/i-educar-seguranca-package/database/migrations
   ```
4. Instalar dependências (se necessário):
   ```bash
   composer require pragmarx/google2fa bacon/bacon-qr-code
   ```

## Schema PostgreSQL

O pacote cria o schema `seguranca` com as tabelas:

- `politica_senha` — configuração de políticas (singleton)
- `historico_senha` — senhas anteriores por usuário
- `mfa_totp` — secrets MFA criptografados
- `webauthn_credential` — credenciais passkey
- `sessao_dispositivo` — sessões e dispositivos conectados
- `login_evento` — auditoria de logins

## Configuração

Edite `config/seguranca.php` ou use variáveis de ambiente:

```env
SEGURANCA_MFA_OBRIGATORIO=false
SEGURANCA_PASSKEYS_ENABLED=true
SEGURANCA_SESSOES_MAX=3
SEGURANCA_SENHA_MIN_LENGTH=8
```

## Rotas Principais

**Admin (autenticado):**
- `/seguranca` — Hub admin
- `/seguranca/politicas` — Políticas de senha
- `/seguranca/minha` — Painel do usuário (MFA, passkeys, sessões)

**Guest:**
- `/seguranca/mfa/desafio` — Challenge pós-login

## Processos

Faixa `882100-882105`:
- **882100** — Raiz
- **882101** — Políticas
- **882102** — MFA
- **882103** — Passkeys
- **882104** — Sessões
- **882105** — Config

## Integração com App

Ver arquivo `EPIC.md` para detalhes de integração com:
- `CatalogoModulos.php`
- `DiretivasModulos.php`
- `UserDashboardService.php`
- Hook de política de senha
- Hook de MFA no login

## Passkeys

⚠️ **Implementação básica** — O suporte a WebAuthn está em modo simplificado (desafio/verificação via cache). Para produção, considere usar biblioteca completa como `web-auth/webauthn-lib`.

## Licença

GPL-2.0-or-later (alinhado ao i-Educar)
