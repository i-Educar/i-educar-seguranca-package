<?php

namespace iEducar\Packages\BuritiSeguranca\Http\Controllers;

use iEducar\Packages\BuritiSeguranca\Services\ConfiguracaoService;
use iEducar\Packages\BuritiSeguranca\Services\PoliticaSenhaService;
use iEducar\Packages\BuritiSeguranca\Support\Acesso;
use iEducar\Packages\BuritiSeguranca\Support\Processos;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

final class HubController extends Controller
{
    public function __construct(
        private readonly PoliticaSenhaService $politicaService,
        private readonly ConfiguracaoService $configService,
    ) {}

    public function index()
    {
        $politica = $this->politicaService->obterPolitica();
        $config = $this->configService->obter();
        $podeUsuarios = Acesso::permite(Processos::USUARIOS);

        $stats = [
            'usuarios_mfa' => DB::table('seguranca.mfa_totp')->whereNotNull('enabled_at')->count(),
            'usuarios_passkeys' => DB::table('seguranca.webauthn_credential')->distinct('ref_cod_usuario')->count('ref_cod_usuario'),
            'sessoes_ativas' => DB::table('seguranca.sessao_dispositivo')->whereNull('revoked_at')->count(),
            'logins_hoje' => DB::table('seguranca.login_evento')
                ->whereDate('created_at', today())
                ->where('resultado', 'ok')
                ->count(),
        ];

        return view('seguranca::hub.index', compact('politica', 'stats', 'config', 'podeUsuarios'));
    }

    public function politicas()
    {
        Acesso::exige(Processos::POLITICAS);
        $politica = $this->politicaService->obterPolitica();

        return view('seguranca::hub.politicas', compact('politica'));
    }

    public function salvarPoliticas(Request $request)
    {
        Acesso::exige(Processos::POLITICAS, 'gravar');

        $validated = $request->validate([
            'min_length' => 'required|integer|min:4|max:128',
            'require_upper' => 'nullable|boolean',
            'require_lower' => 'nullable|boolean',
            'require_number' => 'nullable|boolean',
            'require_symbol' => 'nullable|boolean',
            'history_count' => 'required|integer|min:0|max:20',
            'max_age_days' => 'required|integer|min:0|max:365',
            'lockout_attempts' => 'required|integer|min:3|max:20',
            'lockout_minutes' => 'required|integer|min:5|max:120',
        ]);

        foreach (['require_upper', 'require_lower', 'require_number', 'require_symbol'] as $flag) {
            $validated[$flag] = $request->boolean($flag);
        }

        $this->politicaService->atualizarPolitica($validated);

        return redirect()->route('seguranca.hub.politicas')
            ->with('ok', 'Política de senha atualizada com sucesso.');
    }

    public function configuracoes()
    {
        Acesso::exige(Processos::CONFIG);
        $config = $this->configService->obter();

        return view('seguranca::hub.configuracoes', compact('config'));
    }

    public function salvarConfiguracoes(Request $request)
    {
        Acesso::exige(Processos::CONFIG, 'gravar');

        $validated = $request->validate([
            'mfa_obrigatorio' => 'nullable|boolean',
            'passkeys_enabled' => 'nullable|boolean',
            'max_sessoes' => 'required|integer|min:1|max:20',
            'mfa_janela' => 'required|integer|min:0|max:5',
            'sessoes_rastrear' => 'nullable|boolean',
            'sessoes_inativar_apos_dias' => 'required|integer|min:1|max:365',
            'auditoria_enabled' => 'nullable|boolean',
            'auditoria_reter_dias' => 'required|integer|min:7|max:730',
            'revogar_tokens_ao_suspender' => 'nullable|boolean',
            'deslogar_ao_alterar_seguranca' => 'nullable|boolean',
            'exigir_motivo_suspensao' => 'nullable|boolean',
            'passkeys_rp_name' => 'required|string|max:80',
        ]);

        $this->configService->salvar([
            'mfa_obrigatorio' => $request->boolean('mfa_obrigatorio'),
            'passkeys_enabled' => $request->boolean('passkeys_enabled'),
            'max_sessoes' => (int) $validated['max_sessoes'],
            'mfa_janela' => (int) $validated['mfa_janela'],
            'sessoes_rastrear' => $request->boolean('sessoes_rastrear'),
            'sessoes_inativar_apos_dias' => (int) $validated['sessoes_inativar_apos_dias'],
            'auditoria_enabled' => $request->boolean('auditoria_enabled'),
            'auditoria_reter_dias' => (int) $validated['auditoria_reter_dias'],
            'revogar_tokens_ao_suspender' => $request->boolean('revogar_tokens_ao_suspender'),
            'deslogar_ao_alterar_seguranca' => $request->boolean('deslogar_ao_alterar_seguranca'),
            'exigir_motivo_suspensao' => $request->boolean('exigir_motivo_suspensao'),
            'passkeys_rp_name' => (string) $validated['passkeys_rp_name'],
        ]);

        return redirect()->route('seguranca.hub.configuracoes')
            ->with('ok', 'Configurações de segurança salvas no município.');
    }
}
