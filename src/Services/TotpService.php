<?php

namespace iEducar\Packages\BuritiSeguranca\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

final class TotpService
{
    private Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    public function gerarSecret(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    public function obterOuCriarSecret(int $userId): array
    {
        $mfa = DB::table('seguranca.mfa_totp')
            ->where('ref_cod_usuario', $userId)
            ->first();

        if ($mfa) {
            return [
                'secret' => Crypt::decryptString($mfa->secret_encrypted),
                'confirmed' => $mfa->confirmed_at !== null,
                'enabled' => $mfa->enabled_at !== null,
            ];
        }

        // Criar novo
        $secret = $this->gerarSecret();
        $secretEncrypted = Crypt::encryptString($secret);

        DB::table('seguranca.mfa_totp')->insert([
            'ref_cod_usuario' => $userId,
            'secret_encrypted' => $secretEncrypted,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'secret' => $secret,
            'confirmed' => false,
            'enabled' => false,
        ];
    }

    public function gerarQrCodeSvg(int $userId, string $secret, string $userName): string
    {
        $company = config('seguranca.passkeys.rp_name', 'i-Educar');
        $qrCodeUrl = $this->google2fa->getQRCodeUrl($company, $userName, $secret);

        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);

        return $writer->writeString($qrCodeUrl);
    }

    public function verificarCodigo(string $secret, string $codigo): bool
    {
        $window = config('seguranca.mfa.janela', 1);
        
        return $this->google2fa->verifyKey($secret, $codigo, $window);
    }

    public function confirmar(int $userId, string $codigo): bool
    {
        $mfa = DB::table('seguranca.mfa_totp')
            ->where('ref_cod_usuario', $userId)
            ->first();

        if (!$mfa) {
            return false;
        }

        $secret = Crypt::decryptString($mfa->secret_encrypted);
        
        if (!$this->verificarCodigo($secret, $codigo)) {
            return false;
        }

        // Gerar recovery codes
        $recoveryCodes = $this->gerarRecoveryCodes();

        DB::table('seguranca.mfa_totp')
            ->where('ref_cod_usuario', $userId)
            ->update([
                'confirmed_at' => now(),
                'enabled_at' => now(),
                'recovery_codes_json' => json_encode($recoveryCodes),
                'updated_at' => now(),
            ]);

        return true;
    }

    public function desativar(int $userId): void
    {
        DB::table('seguranca.mfa_totp')
            ->where('ref_cod_usuario', $userId)
            ->delete();
    }

    public function verificarComRecovery(int $userId, string $codigo): bool
    {
        $mfa = DB::table('seguranca.mfa_totp')
            ->where('ref_cod_usuario', $userId)
            ->first();

        if (!$mfa || !$mfa->recovery_codes_json) {
            return false;
        }

        $recoveryCodes = json_decode($mfa->recovery_codes_json, true);
        
        $codigoHash = hash('sha256', $codigo);
        $index = array_search($codigoHash, $recoveryCodes, true);

        if ($index === false) {
            return false;
        }

        // Remover o código usado
        unset($recoveryCodes[$index]);
        $recoveryCodes = array_values($recoveryCodes);

        DB::table('seguranca.mfa_totp')
            ->where('ref_cod_usuario', $userId)
            ->update([
                'recovery_codes_json' => json_encode($recoveryCodes),
                'updated_at' => now(),
            ]);

        return true;
    }

    public function obterRecoveryCodes(int $userId): array
    {
        $mfa = DB::table('seguranca.mfa_totp')
            ->where('ref_cod_usuario', $userId)
            ->first();

        if (!$mfa || !$mfa->recovery_codes_json) {
            return [];
        }

        // Retornar em formato mascarado (apenas para contar)
        $codes = json_decode($mfa->recovery_codes_json, true);
        return array_fill(0, count($codes), 'XXXX-XXXX');
    }

    private function gerarRecoveryCodes(): array
    {
        $count = config('seguranca.mfa.recovery_codes_count', 10);
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(Str::random(8));
            $codes[] = hash('sha256', $code);
        }

        return $codes;
    }

    public function gerarNovosRecoveryCodes(int $userId): array
    {
        $codes = [];
        $hashed = [];

        for ($i = 0; $i < 10; $i++) {
            $code = strtoupper(substr(Str::random(4), 0, 4).'-'.substr(Str::random(4), 0, 4));
            $codes[] = $code;
            $hashed[] = hash('sha256', str_replace('-', '', $code));
        }

        DB::table('seguranca.mfa_totp')
            ->where('ref_cod_usuario', $userId)
            ->update([
                'recovery_codes_json' => json_encode($hashed),
                'updated_at' => now(),
            ]);

        return $codes;
    }

    public function mfaAtivo(int $userId): bool
    {
        $mfa = DB::table('seguranca.mfa_totp')
            ->where('ref_cod_usuario', $userId)
            ->whereNotNull('enabled_at')
            ->first();

        return $mfa !== null;
    }
}
