<?php

namespace iEducar\Packages\BuritiSeguranca\Services;

use App\User;
use iEducar\Packages\BuritiSeguranca\Support\Acesso;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Governança de contas no módulo Segurança (suspensão, tokens, sessões).
 * Suspensão de módulo e de município permanece em /configuracoes/modulos e Configurações gerais.
 */
final class UsuarioGovernancaService
{
    public function __construct(
        private readonly SessaoDispositivoService $sessoes,
        private readonly ConfiguracaoService $config,
        private readonly LoginAuditoriaService $auditoria,
    ) {}

    /**
     * @return array{usuario_id:int,login:string,tokens_revogados:int,sessoes_revogadas:int,passkeys_revogadas:int,ativo:bool}
     */
    public function suspender(User $user, ?string $motivo = null): array
    {
        $this->impedirAutoAlvo($user);

        $cfg = $this->config->obter();
        $tokens = 0;
        $passkeys = 0;

        if ($cfg['revogar_tokens_ao_suspender'] && method_exists($user, 'tokens')) {
            $tokens = (int) $user->tokens()->count();
            $user->tokens()->delete();
        }

        $sessoes = $this->sessoes->revogarTodasDoUsuario((int) $user->getAuthIdentifier());
        $passkeys = $this->revogarPasskeys((int) $user->getAuthIdentifier());

        if (method_exists($user, 'disable')) {
            $user->disable();
        } else {
            $user->employee->ativo = 0;
            $user->employee->save();
            $user->ativo = 0;
            $user->save();
        }

        $motivoFinal = trim((string) ($motivo ?: 'Suspenso via módulo Segurança'));
        try {
            $user->employee->remember_token = null;
            $user->employee->motivo = mb_substr($motivoFinal, 0, 255);
            $user->employee->save();
        } catch (Throwable) {
            //
        }

        $this->auditoria->registrar(
            (int) $user->getAuthIdentifier(),
            (string) request()->ip(),
            (string) request()->userAgent(),
            'revogado'
        );
        $this->registrarEvento('suspender_usuario', $motivoFinal, $user, [
            'tokens_revogados' => $tokens,
            'sessoes_revogadas' => $sessoes,
            'passkeys_revogadas' => $passkeys,
        ]);

        return [
            'usuario_id' => (int) $user->getAuthIdentifier(),
            'login' => (string) $user->login,
            'tokens_revogados' => $tokens,
            'sessoes_revogadas' => $sessoes,
            'passkeys_revogadas' => $passkeys,
            'ativo' => false,
        ];
    }

    /**
     * @return array{usuario_id:int,login:string,ativo:bool}
     */
    public function reativar(User $user): array
    {
        $this->impedirAutoAlvo($user);

        $user->employee->ativo = 1;
        $user->employee->data_expiracao = null;
        $user->employee->motivo = null;
        $user->employee->save();
        $user->ativo = 1;
        $user->save();

        $this->registrarEvento('reativar_usuario', 'Usuário reativado', $user);

        return [
            'usuario_id' => (int) $user->getAuthIdentifier(),
            'login' => (string) $user->login,
            'ativo' => true,
        ];
    }

    /**
     * @return array{usuario_id:int,tokens_revogados:int,sessoes_revogadas:int}
     */
    public function revogarTokensESessoes(User $user, bool $forcarLogout = true): array
    {
        $this->impedirAutoAlvo($user);

        $tokens = 0;
        if (method_exists($user, 'tokens')) {
            $tokens = (int) $user->tokens()->count();
            $user->tokens()->delete();
        }

        try {
            $user->employee->remember_token = null;
            $user->employee->save();
        } catch (Throwable) {
            //
        }

        $sessoes = 0;
        if ($forcarLogout || $this->config->obter()['deslogar_ao_alterar_seguranca']) {
            $sessoes = $this->sessoes->revogarTodasDoUsuario((int) $user->getAuthIdentifier());
        }

        $this->registrarEvento('revogar_tokens_sessoes', 'Tokens e sessões revogados', $user, [
            'tokens_revogados' => $tokens,
            'sessoes_revogadas' => $sessoes,
        ]);

        return [
            'usuario_id' => (int) $user->getAuthIdentifier(),
            'tokens_revogados' => $tokens,
            'sessoes_revogadas' => $sessoes,
        ];
    }

    /**
     * @return array{usuario_id:int,sessoes_revogadas:int}
     */
    public function forcarLogout(User $user): array
    {
        $this->impedirAutoAlvo($user);

        $sessoes = $this->sessoes->revogarTodasDoUsuario((int) $user->getAuthIdentifier());
        try {
            $user->employee->remember_token = null;
            $user->employee->save();
        } catch (Throwable) {
            //
        }

        $this->registrarEvento('forcar_logout', 'Logout forçado em todos os dispositivos', $user, [
            'sessoes_revogadas' => $sessoes,
        ]);

        return [
            'usuario_id' => (int) $user->getAuthIdentifier(),
            'sessoes_revogadas' => $sessoes,
        ];
    }

    /**
     * Ao alterar MFA/passkeys/política da conta, desloga se a diretiva estiver ativa.
     */
    public function aposAlterarSegurancaDaConta(User $user): void
    {
        if (! $this->config->obter()['deslogar_ao_alterar_seguranca']) {
            return;
        }
        if ((int) Auth::id() === (int) $user->getAuthIdentifier()) {
            return;
        }

        $this->forcarLogout($user);
    }

    public function revogarPasskeys(int $userId): int
    {
        try {
            return (int) DB::table('seguranca.webauthn_credential')
                ->where('ref_cod_usuario', $userId)
                ->delete();
        } catch (Throwable) {
            return 0;
        }
    }

    public function desativarMfa(int $userId): bool
    {
        try {
            return DB::table('seguranca.mfa_totp')
                ->where('ref_cod_usuario', $userId)
                ->update([
                    'enabled_at' => null,
                    'confirmed_at' => null,
                    'updated_at' => now(),
                ]) > 0;
        } catch (Throwable) {
            return false;
        }
    }

    /** @param array<string, mixed> $meta */
    private function registrarEvento(string $acao, string $detalhe, User $alvo, array $meta = []): void
    {
        if (! Schema::hasTable('seguranca.login_evento')) {
            return;
        }

        try {
            DB::table('seguranca.login_evento')->insert([
                'ref_cod_usuario' => (int) $alvo->getAuthIdentifier(),
                'ip' => (string) request()->ip(),
                'user_agent' => mb_substr((string) request()->userAgent(), 0, 500),
                'device_label' => 'Admin',
                'resultado' => $acao,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            //
        }

        if (Schema::hasTable('apps_api.evento_governanca')) {
            try {
                $ator = Auth::user();
                DB::table('apps_api.evento_governanca')->insert([
                    'acao' => 'seguranca.'.$acao,
                    'ator_id' => $ator?->getAuthIdentifier(),
                    'ator_login' => $ator?->login,
                    'alvo_usuario_id' => (int) $alvo->getAuthIdentifier(),
                    'alvo_login' => (string) $alvo->login,
                    'detalhe' => mb_substr($detalhe, 0, 500),
                    'meta' => $meta !== [] ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
                    'created_at' => now(),
                ]);
            } catch (Throwable) {
                //
            }
        }
    }

    private function impedirAutoAlvo(User $user): void
    {
        if ((int) Auth::id() === (int) $user->getAuthIdentifier()) {
            abort(422, 'Você não pode aplicar esta ação na própria conta.');
        }
        if (method_exists($user, 'isAdmin') && $user->isAdmin() && ! Acesso::isAdmin()) {
            abort(403, 'Somente administradores podem alterar contas de administrador.');
        }
    }
}
