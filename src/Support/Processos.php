<?php

namespace iEducar\Packages\BuritiSeguranca\Support;

final class Processos
{
    public const int RAIZ = 882100;

    public const int POLITICAS = 882101;

    public const int MFA = 882102;

    public const int PASSKEYS = 882103;

    public const int SESSOES = 882104;

    public const int CONFIG = 882105;

    public const int USUARIOS = 882106;

    /**
     * @return list<int>
     */
    public static function todos(): array
    {
        return [
            self::RAIZ,
            self::POLITICAS,
            self::MFA,
            self::PASSKEYS,
            self::SESSOES,
            self::CONFIG,
            self::USUARIOS,
        ];
    }
}
