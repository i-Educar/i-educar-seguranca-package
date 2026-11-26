<?php

use App\Menu;
use App\Services\MenuCacheService;
use iEducar\Packages\BuritiSeguranca\Support\Processos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu raiz SEGURANÇA logo após Configurações (order 99).
 */
return new class extends Migration
{
    public function up(): void
    {
        $config = Menu::query()
            ->whereNull('parent_id')
            ->where(function ($q) {
                $q->where('process', 25)
                    ->orWhere('title', 'ilike', 'Configura%');
            })
            ->orderBy('order')
            ->first();

        $ordem = $config ? ((int) $config->order) + 1 : 99;

        // Empurra Laguna/Ambiente se colidir no mesmo order.
        Menu::query()
            ->whereNull('parent_id')
            ->where('order', '>=', $ordem)
            ->where('process', '!=', Processos::RAIZ)
            ->increment('order');

        $raiz = Menu::query()->updateOrCreate(['process' => Processos::RAIZ], [
            'parent_id' => null,
            'title' => 'Segurança',
            'description' => 'Políticas de senha, MFA, passkeys e sessões',
            'link' => '/seguranca',
            'icon' => 'fa-shield',
            'order' => $ordem,
            'type' => 1,
            'active' => true,
        ]);

        $links = [
            [Processos::POLITICAS, 'Políticas de senha', '/seguranca/politicas', 'Complexidade e histórico', 1],
            [Processos::MFA, 'Autenticação em dois fatores', '/seguranca/minha/mfa', 'Apps autenticadores (TOTP)', 2],
            [Processos::PASSKEYS, 'Passkeys', '/seguranca/minha', 'Face ID, Touch ID e chaves', 3],
            [Processos::SESSOES, 'Sessões e dispositivos', '/seguranca/sessoes', 'IP, cookies e encerrar remoto', 4],
            [Processos::CONFIG, 'Configurações do módulo', '/seguranca/configuracoes', 'Ajustes gerais', 5],
        ];

        foreach ($links as [$processo, $titulo, $link, $descricao, $ordemFilho]) {
            Menu::query()->updateOrCreate(['process' => $processo], [
                'parent_id' => $raiz->getKey(),
                'title' => $titulo,
                'description' => $descricao,
                'link' => $link,
                'order' => $ordemFilho,
                'type' => 2,
                'active' => true,
            ]);
        }

        // Atalho "Minha segurança" também sob a raiz para o perfil.
        Menu::query()->updateOrCreate(['process' => Processos::RAIZ + 10], [
            'parent_id' => $raiz->getKey(),
            'title' => 'Minha segurança',
            'description' => 'MFA, passkeys, sessões e histórico do usuário',
            'link' => '/seguranca/minha',
            'order' => 0,
            'type' => 2,
            'active' => true,
        ]);

        $processos = array_merge(Processos::todos(), [Processos::RAIZ + 10]);
        if (class_exists(\iEducar\Packages\BuritiLagunaAmbiente\Support\PermissaoMatriz::class)) {
            \iEducar\Packages\BuritiLagunaAmbiente\Support\PermissaoMatriz::conceder($processos);
        } else {
            $tipos = DB::table('pmieducar.tipo_usuario')->where('ativo', 1)->get(['cod_tipo_usuario']);
            foreach ($tipos as $tipo) {
                foreach ($processos as $processo) {
                    $menuId = Menu::query()->where('process', $processo)->value('id');
                    if ($menuId === null) {
                        continue;
                    }
                    DB::table('pmieducar.menu_tipo_usuario')->updateOrInsert(
                        ['ref_cod_tipo_usuario' => $tipo->cod_tipo_usuario, 'menu_id' => $menuId],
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
        $processos = array_merge(Processos::todos(), [Processos::RAIZ + 10]);
        $ids = Menu::query()->whereIn('process', $processos)->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('pmieducar.menu_tipo_usuario')->whereIn('menu_id', $ids)->delete();
            Menu::query()->whereIn('id', $ids)->delete();
        }
        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }
};
