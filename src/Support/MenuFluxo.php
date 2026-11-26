<?php

namespace iEducar\Packages\BuritiSeguranca\Support;

final class MenuFluxo
{
    /**
     * @param  array{usuarios?:bool,politicas?:bool,config?:bool}|null  $perms
     * @return list<array{nome:string,itens:list<array{chave:string,rotulo:string,url:string,icone:string}>}>
     */
    public static function grupos(?array $perms = null): array
    {
        $perms ??= Acesso::permiteMenu();

        $admin = [
            ['chave' => 'hub', 'rotulo' => 'Painel', 'url' => '/seguranca', 'icone' => 'fa-th-large'],
        ];

        if ($perms['usuarios'] ?? true) {
            $admin[] = ['chave' => 'usuarios', 'rotulo' => 'Usuários', 'url' => '/seguranca/usuarios', 'icone' => 'fa-users'];
        }
        if ($perms['politicas'] ?? true) {
            $admin[] = ['chave' => 'politicas', 'rotulo' => 'Políticas de senha', 'url' => '/seguranca/politicas', 'icone' => 'fa-key'];
        }
        if ($perms['config'] ?? true) {
            $admin[] = ['chave' => 'config', 'rotulo' => 'Configurações', 'url' => '/seguranca/configuracoes', 'icone' => 'fa-cog'];
        }

        $admin[] = [
            'chave' => 'modulos',
            'rotulo' => 'Ativar / desativar módulo',
            'url' => '/configuracoes/modulos?modulo=seguranca&abrir=1',
            'icone' => 'fa-sliders',
        ];

        return [
            [
                'nome' => 'Minha conta',
                'itens' => [
                    ['chave' => 'minha', 'rotulo' => 'Minha segurança', 'url' => '/seguranca/minha', 'icone' => 'fa-user-secret'],
                    ['chave' => 'mfa', 'rotulo' => 'Autenticação MFA', 'url' => '/seguranca/minha/mfa', 'icone' => 'fa-mobile'],
                    ['chave' => 'sessoes', 'rotulo' => 'Sessões e dispositivos', 'url' => '/seguranca/sessoes', 'icone' => 'fa-desktop'],
                ],
            ],
            [
                'nome' => 'Administração',
                'itens' => $admin,
            ],
        ];
    }
}
