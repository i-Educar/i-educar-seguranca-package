<?php

use App\Menu;
use App\Services\MenuCacheService;
use iEducar\Packages\BuritiSeguranca\Support\Processos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $raiz = Menu::query()->where('process', Processos::RAIZ)->first();
        if ($raiz === null) {
            return;
        }

        Menu::query()->updateOrCreate(['process' => Processos::USUARIOS], [
            'parent_id' => $raiz->getKey(),
            'title' => 'Usuários e acessos',
            'description' => 'Suspender, revogar tokens e forçar logout',
            'link' => '/seguranca/usuarios',
            'order' => 6,
            'type' => 2,
            'active' => true,
        ]);

        if (class_exists(\iEducar\Packages\BuritiLagunaAmbiente\Support\PermissaoMatriz::class)) {
            \iEducar\Packages\BuritiLagunaAmbiente\Support\PermissaoMatriz::conceder([Processos::USUARIOS]);
        } else {
            $menuId = Menu::query()->where('process', Processos::USUARIOS)->value('id');
            if ($menuId) {
                $tipos = DB::table('pmieducar.tipo_usuario')->where('ativo', 1)->pluck('cod_tipo_usuario');
                foreach ($tipos as $tipo) {
                    DB::table('pmieducar.menu_tipo_usuario')->updateOrInsert(
                        ['ref_cod_tipo_usuario' => $tipo, 'menu_id' => $menuId],
                        ['cadastra' => 1, 'visualiza' => 1, 'exclui' => 0],
                    );
                }
            }
        }

        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }

    public function down(): void
    {
        $menuId = Menu::query()->where('process', Processos::USUARIOS)->value('id');
        if ($menuId) {
            DB::table('pmieducar.menu_tipo_usuario')->where('menu_id', $menuId)->delete();
            Menu::query()->where('id', $menuId)->delete();
        }
        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }
};
