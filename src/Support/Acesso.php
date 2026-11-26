<?php

namespace iEducar\Packages\BuritiSeguranca\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class Acesso
{
    public static function usuario(): mixed
    {
        return Auth::guard('web')->user() ?? Auth::user();
    }

    public static function isAdmin(): bool
    {
        $u = self::usuario();
        if ($u === null) {
            return false;
        }
        if (method_exists($u, 'isAdmin') && $u->isAdmin()) {
            return true;
        }

        return (int) ($u->ref_cod_tipo_usuario ?? 0) === 1
            || (int) (data_get($u, 'type.level') ?? data_get($u, 'type.nivel') ?? 0) === 1;
    }

    public static function permite(int $processo, string $acao = 'ver'): bool
    {
        if (self::isAdmin()) {
            return true;
        }

        $u = self::usuario();
        if ($u === null) {
            return false;
        }

        $menuId = DB::table('menus')->where('process', $processo)->value('id');
        if ($menuId === null) {
            return false;
        }

        $linha = DB::table('pmieducar.menu_tipo_usuario')
            ->where('menu_id', $menuId)
            ->where('ref_cod_tipo_usuario', (int) ($u->ref_cod_tipo_usuario ?? 0))
            ->first();

        if ($linha === null) {
            return false;
        }

        return match ($acao) {
            'gravar' => (int) ($linha->cadastra ?? 0) === 1,
            'excluir' => (int) ($linha->exclui ?? 0) === 1,
            default => (int) ($linha->visualiza ?? 0) === 1,
        };
    }

    public static function exige(int $processo, string $acao = 'ver'): void
    {
        if (! self::permite($processo, $acao)) {
            abort(403, 'Sem permissão para esta ação de segurança.');
        }
    }

    /** @return array{usuarios:bool,politicas:bool,config:bool} */
    public static function permiteMenu(): array
    {
        return [
            'usuarios' => self::permite(Processos::USUARIOS),
            'politicas' => self::permite(Processos::POLITICAS),
            'config' => self::permite(Processos::CONFIG),
        ];
    }
}
