<?php

namespace iEducar\Packages\BuritiSeguranca\Http\Controllers;

use App\User;
use iEducar\Packages\BuritiSeguranca\Services\ConfiguracaoService;
use iEducar\Packages\BuritiSeguranca\Services\SessaoDispositivoService;
use iEducar\Packages\BuritiSeguranca\Services\UsuarioGovernancaService;
use iEducar\Packages\BuritiSeguranca\Support\Acesso;
use iEducar\Packages\BuritiSeguranca\Support\Processos;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class UsuariosAdminController extends Controller
{
    public function __construct(
        private readonly UsuarioGovernancaService $governanca,
        private readonly SessaoDispositivoService $sessoes,
        private readonly ConfiguracaoService $config,
    ) {}

    public function index(Request $request)
    {
        Acesso::exige(Processos::USUARIOS);

        $q = trim((string) $request->get('q', ''));
        $filtro = (string) $request->get('status', 'todos');

        $query = DB::table('pmieducar.usuario as u')
            ->join('portal.funcionario as f', 'f.ref_cod_pessoa_fj', '=', 'u.cod_usuario')
            ->join('cadastro.pessoa as p', 'p.idpes', '=', 'u.cod_usuario')
            ->leftJoin('pmieducar.tipo_usuario as t', 't.cod_tipo_usuario', '=', 'u.ref_cod_tipo_usuario')
            ->select([
                'u.cod_usuario',
                'f.matricula as login',
                'f.email',
                'f.ativo as funcionario_ativo',
                'u.ativo as usuario_ativo',
                'f.motivo',
                'f.data_expiracao',
                'p.nome',
                't.nm_tipo',
            ])
            ->orderBy('p.nome');

        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $query->where(function ($w) use ($like): void {
                $w->where('f.matricula', 'ilike', $like)
                    ->orWhere('p.nome', 'ilike', $like)
                    ->orWhere('f.email', 'ilike', $like);
            });
        }

        if ($filtro === 'ativos') {
            $query->where('f.ativo', 1)->where('u.ativo', 1);
        } elseif ($filtro === 'suspensos') {
            $query->where(function ($w): void {
                $w->where('f.ativo', '<>', 1)->orWhere('u.ativo', '<>', 1);
            });
        }

        $usuarios = $query->limit(100)->get()->map(static function ($row): array {
            $ativo = (int) $row->funcionario_ativo === 1 && (int) $row->usuario_ativo === 1;

            return [
                'id' => (int) $row->cod_usuario,
                'nome' => (string) $row->nome,
                'login' => (string) $row->login,
                'email' => (string) ($row->email ?? ''),
                'tipo' => (string) ($row->nm_tipo ?? '—'),
                'ativo' => $ativo,
                'motivo' => (string) ($row->motivo ?? ''),
            ];
        })->all();

        $stats = [
            'ativos' => DB::table('portal.funcionario as f')
                ->join('pmieducar.usuario as u', 'u.cod_usuario', '=', 'f.ref_cod_pessoa_fj')
                ->where('f.ativo', 1)->where('u.ativo', 1)->count(),
            'suspensos' => DB::table('portal.funcionario as f')
                ->join('pmieducar.usuario as u', 'u.cod_usuario', '=', 'f.ref_cod_pessoa_fj')
                ->where(function ($w): void {
                    $w->where('f.ativo', '<>', 1)->orWhere('u.ativo', '<>', 1);
                })->count(),
        ];

        return view('seguranca::usuarios.index', compact('usuarios', 'q', 'filtro', 'stats'));
    }

    public function show(int $id)
    {
        Acesso::exige(Processos::USUARIOS);

        $user = User::query()->findOrFail($id);
        $userId = (int) $user->getAuthIdentifier();

        $tokens = [];
        if (Schema::hasTable('personal_access_tokens') && method_exists($user, 'tokens')) {
            $tokens = $user->tokens()->orderByDesc('last_used_at')->limit(50)->get()->map(static fn ($t): array => [
                'id' => (int) $t->id,
                'name' => (string) $t->name,
                'last_used_at' => $t->last_used_at,
                'created_at' => $t->created_at,
                'expires_at' => $t->expires_at ?? null,
            ])->all();
        }

        $sessoes = $this->sessoes->listarSessoesAtivas($userId);
        $passkeys = DB::table('seguranca.webauthn_credential')
            ->where('ref_cod_usuario', $userId)
            ->orderByDesc('created_at')
            ->get();
        $mfa = DB::table('seguranca.mfa_totp')->where('ref_cod_usuario', $userId)->first();
        $config = $this->config->obter();

        $ativo = method_exists($user, 'isActive') ? $user->isActive() : ((int) $user->ativo === 1);

        return view('seguranca::usuarios.show', [
            'user' => $user,
            'ativo' => $ativo,
            'tokens' => $tokens,
            'sessoes' => $sessoes,
            'passkeys' => $passkeys,
            'mfa' => $mfa,
            'config' => $config,
            'motivo' => (string) ($user->employee->motivo ?? ''),
        ]);
    }

    public function suspender(Request $request, int $id)
    {
        Acesso::exige(Processos::USUARIOS, 'gravar');

        $cfg = $this->config->obter();
        $rules = ['motivo' => ($cfg['exigir_motivo_suspensao'] ? 'required' : 'nullable').'|string|max:255'];
        $validated = $request->validate($rules);

        $user = User::query()->findOrFail($id);
        $result = $this->governanca->suspender($user, $validated['motivo'] ?? null);

        return redirect()
            ->route('seguranca.usuarios.show', $id)
            ->with('ok', "Usuário {$result['login']} suspenso. Tokens: {$result['tokens_revogados']}, sessões: {$result['sessoes_revogadas']}, passkeys: {$result['passkeys_revogadas']}.");
    }

    public function reativar(int $id)
    {
        Acesso::exige(Processos::USUARIOS, 'gravar');

        $user = User::query()->findOrFail($id);
        $result = $this->governanca->reativar($user);

        return redirect()
            ->route('seguranca.usuarios.show', $id)
            ->with('ok', "Usuário {$result['login']} reativado.");
    }

    public function revogarAcessos(int $id)
    {
        Acesso::exige(Processos::USUARIOS, 'gravar');

        $user = User::query()->findOrFail($id);
        $result = $this->governanca->revogarTokensESessoes($user, true);

        return redirect()
            ->route('seguranca.usuarios.show', $id)
            ->with('ok', "Acessos revogados: {$result['tokens_revogados']} token(s) e {$result['sessoes_revogadas']} sessão(ões).");
    }

    public function forcarLogout(int $id)
    {
        Acesso::exige(Processos::USUARIOS, 'gravar');

        $user = User::query()->findOrFail($id);
        $result = $this->governanca->forcarLogout($user);

        return redirect()
            ->route('seguranca.usuarios.show', $id)
            ->with('ok', "Logout forçado em {$result['sessoes_revogadas']} sessão(ões).");
    }

    public function revogarToken(int $id, int $tokenId)
    {
        Acesso::exige(Processos::USUARIOS, 'gravar');

        $user = User::query()->findOrFail($id);
        if (! method_exists($user, 'tokens')) {
            return back()->withErrors(['error' => 'Tokens não disponíveis.']);
        }

        $apagado = $user->tokens()->where('id', $tokenId)->delete();
        if (! $apagado) {
            return back()->withErrors(['error' => 'Token não encontrado.']);
        }

        if ($this->config->obter()['deslogar_ao_alterar_seguranca']) {
            $this->governanca->aposAlterarSegurancaDaConta($user);
        }

        return redirect()
            ->route('seguranca.usuarios.show', $id)
            ->with('ok', 'Token revogado.');
    }

    public function resetarFatores(int $id)
    {
        Acesso::exige(Processos::USUARIOS, 'gravar');

        $user = User::query()->findOrFail($id);
        $userId = (int) $user->getAuthIdentifier();

        $this->governanca->desativarMfa($userId);
        $passkeys = $this->governanca->revogarPasskeys($userId);
        $this->governanca->aposAlterarSegurancaDaConta($user);

        return redirect()
            ->route('seguranca.usuarios.show', $id)
            ->with('ok', "Fatores de autenticação resetados. Passkeys removidas: {$passkeys}.");
    }
}
