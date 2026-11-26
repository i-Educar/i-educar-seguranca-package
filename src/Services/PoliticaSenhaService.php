<?php

namespace iEducar\Packages\BuritiSeguranca\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class PoliticaSenhaService
{
    public function obterPolitica(): array
    {
        $politica = DB::table('seguranca.politica_senha')->first();
        
        if (!$politica) {
            return config('seguranca.politica_senha');
        }

        return [
            'min_length' => $politica->min_length,
            'require_upper' => $politica->require_upper,
            'require_lower' => $politica->require_lower,
            'require_number' => $politica->require_number,
            'require_symbol' => $politica->require_symbol,
            'history_count' => $politica->history_count,
            'max_age_days' => $politica->max_age_days,
            'lockout_attempts' => $politica->lockout_attempts,
            'lockout_minutes' => $politica->lockout_minutes,
        ];
    }

    public function atualizarPolitica(array $dados): void
    {
        $payload = array_merge($dados, ['updated_at' => now()]);
        $id = DB::table('seguranca.politica_senha')->value('id');
        if ($id) {
            DB::table('seguranca.politica_senha')->where('id', $id)->update($payload);

            return;
        }

        DB::table('seguranca.politica_senha')->insert(array_merge($payload, ['created_at' => now()]));
    }

    public function validarSenha(string $senha, int $userId): array
    {
        $politica = $this->obterPolitica();
        $erros = [];

        // Comprimento mínimo
        if (strlen($senha) < $politica['min_length']) {
            $erros[] = "A senha deve ter no mínimo {$politica['min_length']} caracteres.";
        }

        // Letra maiúscula
        if ($politica['require_upper'] && !preg_match('/[A-Z]/', $senha)) {
            $erros[] = 'A senha deve conter pelo menos uma letra maiúscula.';
        }

        // Letra minúscula
        if ($politica['require_lower'] && !preg_match('/[a-z]/', $senha)) {
            $erros[] = 'A senha deve conter pelo menos uma letra minúscula.';
        }

        // Número
        if ($politica['require_number'] && !preg_match('/[0-9]/', $senha)) {
            $erros[] = 'A senha deve conter pelo menos um número.';
        }

        // Símbolo
        if ($politica['require_symbol'] && !preg_match('/[^A-Za-z0-9]/', $senha)) {
            $erros[] = 'A senha deve conter pelo menos um caractere especial.';
        }

        // Verificar histórico
        if ($politica['history_count'] > 0) {
            $historico = DB::table('seguranca.historico_senha')
                ->where('ref_cod_usuario', $userId)
                ->orderByDesc('created_at')
                ->limit($politica['history_count'])
                ->pluck('password_hash');

            foreach ($historico as $hashAntigo) {
                if (Hash::check($senha, $hashAntigo)) {
                    $erros[] = "Esta senha já foi utilizada recentemente. Escolha uma senha diferente.";
                    break;
                }
            }
        }

        return $erros;
    }

    public function registrarNoHistorico(int $userId, string $passwordHash): void
    {
        DB::table('seguranca.historico_senha')->insert([
            'ref_cod_usuario' => $userId,
            'password_hash' => $passwordHash,
            'created_at' => now(),
        ]);

        // Manter apenas o limite configurado
        $politica = $this->obterPolitica();
        $idsParaManter = DB::table('seguranca.historico_senha')
            ->where('ref_cod_usuario', $userId)
            ->orderByDesc('created_at')
            ->limit($politica['history_count'])
            ->pluck('id');

        if ($idsParaManter->isNotEmpty()) {
            DB::table('seguranca.historico_senha')
                ->where('ref_cod_usuario', $userId)
                ->whereNotIn('id', $idsParaManter)
                ->delete();
        }
    }
}
