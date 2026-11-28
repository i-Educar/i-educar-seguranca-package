# Segurança e autenticação avançada

Camada de segurança do i-Educar: MFA (TOTP), Passkeys, políticas de senha, sessões/dispositivos e auditoria de login.

Composer: `buriti/i-educar-seguranca-package`

## Para que serve

Eleva o padrão de acesso da SME e das escolas com autenticação multifator, chaves de acesso, regras de senha e visibilidade de sessões — sem alterar a identidade de negócio dos módulos pedagógicos.

## Desenho de funções

| Função | Entrega |
| --- | --- |
| MFA TOTP | Segundo fator por aplicativo autenticador |
| Passkeys | Autenticação sem senha quando suportado |
| Política de senha | Regras configuráveis de complexidade e rotação |
| Sessões e dispositivos | Gestão e revogação de acessos |
| Auditoria de login | Trilha de tentativas e eventos de autenticação |

## Quem usa

- Administradores
- Todos os usuários autenticados

## Integrações

- Autenticação do núcleo Laravel/i-Educar
- Ambiente admin (política de senha)

## Compatibilidade

| Produto | Versão |
| --- | --- |
| **i-Educar** | **2.12.x** |
| **i-Diário** | Portabilis i-Diário (API / SSO do núcleo) |
| Pacote | `0.1.0` |

Declarado em `composer.json` → `extra.ieducar` / `extra.idiario`.

## Documentação

| Documento | Uso |
| --- | --- |
| [`EPIC.md`](./EPIC.md) | Escopo de produto, aceite e critérios |
| [`ROADMAP.md`](./ROADMAP.md) | Fases e entregas |
| [`TODO.md`](./TODO.md) | Backlog operacional |

---

Licença: **GPL-2.0-or-later** · Organização [i-Educar](https://github.com/i-Educar)
