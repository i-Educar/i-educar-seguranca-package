<?php

namespace iEducar\Packages\BuritiSeguranca\Support;

final class Identidade
{
    public const string COR = '#7f1d1d';

    public const string DESTAQUE = '#991b1b';

    public const string CLARA = '#fdeceb';

    public const string ICONE = 'fa-shield';

    public const string NOME = 'Segurança';

    /** @return array{cor:string,destaque:string,clara:string,icone:string,nome:string,descricao:string} */
    public static function tokens(): array
    {
        return [
            'cor' => self::COR,
            'destaque' => self::DESTAQUE,
            'clara' => self::CLARA,
            'icone' => self::ICONE,
            'nome' => self::NOME,
            'descricao' => 'Contas, MFA, passkeys, sessões e governança de risco',
        ];
    }
}
