<?php

namespace iEducar\Packages\BuritiSeguranca\Services;

use App\Models\Notification;
use App\Models\NotificationType;
use App\Services\NotificationService;
use App\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Avalia postura de segurança da conta (senha × política e MFA)
 * e emite aviso + notificação sem spam a cada login.
 */
final class AvisoSegurancaContaService
{
    public function __construct(
        private readonly PoliticaSenhaService $politicaService,
        private readonly TotpService $totpService,
    ) {}

    /**
     * @return array{
     *   disponivel:bool,
     *   senha_fora_politica:bool,
     *   senha_expirada:bool,
     *   senha_forcar_troca:bool,
     *   mfa_ausente:bool,
     *   avisos:list<array{chave:string,titulo:string,detalhe:string,url:string,icone:string,tom:string}>
     * }
     */
    public function avaliar(User $user, ?string $senhaPlain = null): array
    {
        $vazio = [
            'disponivel' => false,
            'senha_fora_politica' => false,
            'senha_expirada' => false,
            'senha_forcar_troca' => false,
            'mfa_ausente' => false,
            'avisos' => [],
        ];

        if (! $this->moduloSegurancaAtivo()) {
            return $vazio;
        }

        $userId = (int) $user->getKey();
        $politica = $this->politicaService->obterPolitica();

        $forcarTroca = false;
        try {
            $forcarTroca = (bool) ($user->employee?->force_reset_password ?? false);
        } catch (\Throwable) {
            $forcarTroca = false;
        }

        $senhaExpirada = $this->senhaExpirada($user, (int) ($politica['max_age_days'] ?? 0));

        $senhaForaPolitica = false;
        if (is_string($senhaPlain) && $senhaPlain !== '') {
            $senhaForaPolitica = $this->politicaService->validarSenha($senhaPlain, $userId) !== [];
            if ($senhaForaPolitica) {
                session(['seguranca.senha_fora_politica' => true]);
            } else {
                session()->forget('seguranca.senha_fora_politica');
            }
        } elseif ($forcarTroca || $senhaExpirada) {
            $senhaForaPolitica = true;
        } elseif ((bool) session('seguranca.senha_fora_politica')) {
            // Mantém o aviso da validação feita no login até a senha ser trocada.
            $senhaForaPolitica = true;
        } else {
            session()->forget('seguranca.senha_fora_politica');
        }

        if (! $forcarTroca && ! $senhaExpirada && ! $senhaForaPolitica) {
            session()->forget('seguranca.senha_fora_politica');
        }

        $mfaAusente = false;
        if (! \iEducar\Packages\BuritiSeguranca\Support\MfaAmbiente::desativadoAqui()) {
            try {
                $mfaAusente = ! $this->totpService->mfaAtivo($userId);
            } catch (\Throwable) {
                $mfaAusente = false;
            }
        }

        $avisos = [];
        if ($forcarTroca || $senhaForaPolitica || $senhaExpirada) {
            $detalhe = $forcarTroca
                ? 'Sua senha precisa ser atualizada antes de continuar com segurança.'
                : ($senhaExpirada
                    ? 'Sua senha ultrapassou o prazo da política institucional. Atualize-a agora.'
                    : 'Sua senha atual não atende à política (tamanho, letras, números ou símbolos).');
            $avisos[] = [
                'chave' => 'senha',
                'titulo' => $forcarTroca ? 'Troca de senha obrigatória' : 'Senha fora da política de segurança',
                'detalhe' => $detalhe,
                'url' => route('change-password'),
                'icone' => 'fa-lock',
                'tom' => $forcarTroca ? 'erro' : 'alerta',
            ];
        }

        if ($mfaAusente) {
            $avisos[] = [
                'chave' => 'mfa',
                'titulo' => 'Duplo fator ainda não ativado',
                'detalhe' => 'Ative o MFA para proteger sua conta com um segundo fator de verificação.',
                'url' => url('/seguranca/minha/mfa'),
                'icone' => 'fa-shield',
                'tom' => 'alerta',
            ];
        }

        return [
            'disponivel' => true,
            'senha_fora_politica' => $senhaForaPolitica || $forcarTroca || $senhaExpirada,
            'senha_expirada' => $senhaExpirada,
            'senha_forcar_troca' => $forcarTroca,
            'mfa_ausente' => $mfaAusente,
            'avisos' => $avisos,
        ];
    }

    /**
     * Cria notificação(ões) e grava flags de sessão (sem repetir aviso lido recentemente).
     *
     * @param  array{avisos:list<array{chave:string,titulo:string,detalhe:string,url:string}>}  $avaliacao
     */
    public function notificarSeNecessario(User $user, array $avaliacao): void
    {
        if (! $this->moduloSegurancaAtivo()) {
            return;
        }

        $avisos = $avaliacao['avisos'] ?? [];
        if ($avisos === []) {
            session()->forget(['seguranca.senha_fora_politica', 'seguranca.mfa_ausente']);

            return;
        }

        if (! empty($avaliacao['senha_fora_politica']) || ! empty($avaliacao['senha_forcar_troca']) || ! empty($avaliacao['senha_expirada'])) {
            session(['seguranca.senha_fora_politica' => true]);
        }
        if (! empty($avaliacao['mfa_ausente'])) {
            session(['seguranca.mfa_ausente' => true]);
        }

        $temTabela = false;
        try {
            $temTabela = Schema::hasTable('notifications') || Schema::hasTable('public.notifications');
        } catch (\Throwable) {
            $temTabela = true;
        }
        if (! class_exists(NotificationService::class) || ! $temTabela) {
            return;
        }

        $svc = app(NotificationService::class);
        $userId = (int) $user->getKey();

        foreach ($avisos as $aviso) {
            $chave = (string) ($aviso['chave'] ?? '');
            $titulo = (string) ($aviso['titulo'] ?? '');
            $detalhe = (string) ($aviso['detalhe'] ?? '');
            $url = (string) ($aviso['url'] ?? url('/seguranca/minha'));
            if ($titulo === '') {
                continue;
            }
            if ($this->jaNotificouRecentemente($userId, $chave, $titulo)) {
                continue;
            }
            try {
                $svc->createByUser(
                    $userId,
                    $titulo.($detalhe !== '' ? ' — '.$detalhe : ''),
                    $url,
                    NotificationType::OTHER
                );
            } catch (\Throwable) {
                //
            }
        }
    }

    private function senhaExpirada(User $user, int $maxAgeDays): bool
    {
        if ($maxAgeDays <= 0) {
            return false;
        }

        $ultimaTroca = null;
        try {
            $raw = $user->employee?->data_troca_senha ?? null;
            if ($raw !== null && $raw !== '') {
                $ultimaTroca = $raw instanceof Carbon ? $raw->copy() : Carbon::parse((string) $raw);
            }
        } catch (\Throwable) {
            $ultimaTroca = null;
        }

        if ($ultimaTroca === null && Schema::hasTable('seguranca.historico_senha')) {
            try {
                $ts = \Illuminate\Support\Facades\DB::table('seguranca.historico_senha')
                    ->where('ref_cod_usuario', (int) $user->getKey())
                    ->orderByDesc('created_at')
                    ->value('created_at');
                if ($ts) {
                    $ultimaTroca = Carbon::parse((string) $ts);
                }
            } catch (\Throwable) {
                //
            }
        }

        if ($ultimaTroca === null) {
            return false;
        }

        return $ultimaTroca->copy()->startOfDay()->lt(now()->subDays($maxAgeDays)->startOfDay());
    }

    private function jaNotificouRecentemente(int $userId, string $chave, string $titulo): bool
    {
        try {
            $needle = $chave === 'mfa' ? 'duplo fator' : 'política de senha';
            if ($chave === 'senha' && str_contains(mb_strtolower($titulo), 'obrigatória')) {
                $needle = 'troca de senha';
            }

            return Notification::query()
                ->where('user_id', $userId)
                ->where('created_at', '>=', now()->subDays(7))
                ->whereRaw('lower(text) like ?', ['%'.mb_strtolower($needle).'%'])
                ->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    private function moduloSegurancaAtivo(): bool
    {
        if (! class_exists(TotpService::class) || ! class_exists(PoliticaSenhaService::class)) {
            return false;
        }
        if (class_exists(\iEducar\Packages\BuritiLagunaAmbiente\Support\ModuloConfiguracao::class)
            && ! \iEducar\Packages\BuritiLagunaAmbiente\Support\ModuloConfiguracao::ativo('seguranca')) {
            return false;
        }

        return true;
    }
}
