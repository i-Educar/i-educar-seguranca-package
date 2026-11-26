# Guia de Instalação — Pacote Segurança

## 1. Dependências

O pacote requer as seguintes bibliotecas:

```bash
composer require pragmarx/google2fa:^8.0
composer require bacon/bacon-qr-code:^3.0
composer require jenssegers/agent:^2.6
```

**Nota:** Se `jenssegers/agent` já estiver no app, pule esta etapa.

## 2. Registrar no Autoload

Já está configurado em:
- `/home/jadergabriel/i-educar/composer.json` (PSR-4 autoload)
- `/home/jadergabriel/i-educar/packages/plug-and-play.json`

Rodar:

```bash
composer dump-autoload
```

## 3. Rodar Migrations

```bash
php artisan migrate --path=packages/buriti/i-educar-seguranca-package/database/migrations
```

Isso criará:
- Schema `seguranca`
- Tabelas: `politica_senha`, `historico_senha`, `mfa_totp`, `webauthn_credential`, `sessao_dispositivo`, `login_evento`
- Menu e processos (882100-882105)

## 4. Publicar Configuração (opcional)

```bash
php artisan vendor:publish --tag=seguranca-config
```

Ou edite diretamente `config/seguranca.php` no pacote.

## 5. Verificar Integração

**CatalogoModulos:**
Checar se módulo `seguranca` aparece em:
```
packages/buriti/i-educar-laguna-ambiente-package/src/Support/CatalogoModulos.php
```

**DiretivasModulos:**
Checar entrada em:
```
packages/buriti/i-educar-laguna-ambiente-package/src/Support/DiretivasModulos.php
```

**UserDashboardService:**
Regra ordem 191 adicionada em:
```
app/Services/UserDashboardService.php
```

## 6. Testar

### URLs principais:

- **Hub Admin:** `/seguranca`
- **Políticas:** `/seguranca/politicas`
- **Minha Segurança (usuário):** `/seguranca/minha`
- **MFA Challenge:** `/seguranca/mfa/desafio` (pós-login se MFA ativo)

### Checar rotas:

```bash
php artisan route:list | grep seguranca
```

### Listar processos:

```sql
SELECT * FROM pmieducar.processo WHERE cod_processo BETWEEN 882100 AND 882105;
```

## 7. Ativar MFA para Teste

1. Acesse `/seguranca/minha`
2. Clique em **Configurar MFA**
3. Escaneie QR Code com Google Authenticator
4. Digite código de 6 dígitos
5. Guarde recovery codes
6. Faça logout e login novamente — será solicitado MFA

## 8. Troubleshooting

### Erro: Class not found
```bash
composer dump-autoload
php artisan clear-compiled
php artisan cache:clear
```

### Tabelas não criadas
```bash
php artisan migrate:status
php artisan migrate --path=packages/buriti/i-educar-seguranca-package/database/migrations --force
```

### Menus não aparecem
Verificar se usuário tem permissão nos processos 882100-882105 em `pmieducar.menu_tipo_usuario`.

## 9. Produção

- Configure `.env`:
  ```
  SEGURANCA_MFA_OBRIGATORIO=false
  SEGURANCA_PASSKEYS_ENABLED=true
  SEGURANCA_SESSOES_MAX=3
  ```

- Ajuste políticas em `/seguranca/politicas`
- Oriente usuários a configurarem MFA

## Suporte

Consulte `README.md` e `EPIC.md` para detalhes técnicos.
