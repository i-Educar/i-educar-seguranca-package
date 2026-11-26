<?php

namespace iEducar\Packages\BuritiSeguranca\Http\Controllers;

use iEducar\Packages\BuritiSeguranca\Services\LoginAuditoriaService;
use iEducar\Packages\BuritiSeguranca\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

final class MfaChallengeController extends Controller
{
    public function __construct(
        private readonly TotpService $totpService,
        private readonly LoginAuditoriaService $auditoriaService,
    ) {}

    public function mostrar()
    {
        $pendingUserId = session('mfa.pending_user_id');
        
        if (! $pendingUserId) {
            return redirect('/login');
        }

        return view('seguranca::mfa.challenge');
    }

    public function verificar(Request $request)
    {
        $request->validate([
            'codigo' => 'required|string',
        ]);

        $pendingUserId = session('mfa.pending_user_id');

        if (! $pendingUserId) {
            return redirect('/login')->withErrors(['codigo' => 'Sessão expirada. Faça login novamente.']);
        }

        $user = \App\User::find($pendingUserId);

        if (! $user) {
            return redirect('/login')->withErrors(['codigo' => 'Usuário não encontrado.']);
        }

        $mfa = \Illuminate\Support\Facades\DB::table('seguranca.mfa_totp')
            ->where('ref_cod_usuario', $pendingUserId)
            ->first();

        if (! $mfa) {
            return back()->withErrors(['codigo' => 'MFA não configurado.']);
        }

        $secret = \Illuminate\Support\Facades\Crypt::decryptString($mfa->secret_encrypted);
        $codigo = trim((string) $request->codigo);
        $valido = false;

        if (strlen($codigo) === 6 && ctype_digit($codigo)) {
            $valido = $this->totpService->verificarCodigo($secret, $codigo);
        } else {
            $valido = $this->totpService->verificarComRecovery(
                (int) $pendingUserId,
                strtoupper(str_replace(['-', ' '], '', $codigo))
            );
        }

        if (! $valido) {
            $this->auditoriaService->registrar(
                (int) $pendingUserId,
                (string) $request->ip(),
                (string) $request->userAgent(),
                'mfa_falha'
            );

            return back()->withErrors(['codigo' => 'Código inválido.']);
        }

        session()->forget('mfa.pending_user_id');
        session()->put('mfa.just_verified', true);
        Auth::login($user);

        $this->auditoriaService->registrar(
            (int) $pendingUserId,
            (string) $request->ip(),
            (string) $request->userAgent(),
            'mfa_ok'
        );

        return redirect()->intended('/painel');
    }
}
