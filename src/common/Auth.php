<?php
declare(strict_types=1);

namespace PawRescue\common;

final class Auth
{
    public const ADMINISTRATOR = 'administrator';
    public const STAF_STREHIMORE = 'stafStrehimore';

    public static function hyr(string $perdoruesi, string $fjalekalimi): ?array
    {
        $p = Config::merr('perdoruesit', [])[$perdoruesi] ?? null;
        if ($p === null || !password_verify($fjalekalimi, $p['fjalekalimi'])) {
            return null;
        }
        return ['perdoruesi' => $perdoruesi, 'roli' => $p['roli'], 'token' => $p['token']];
    }

    public static function roli(?string $token): ?string
    {
        if ($token === null || $token === '') {
            return null;
        }
        foreach (Config::merr('perdoruesit', []) as $p) {
            if (hash_equals($p['token'], $token)) {
                return $p['roli'];
            }
        }
        return null;
    }

    public static function lejohet(?string $token): bool
    {
        return self::roli($token) !== null;
    }

    public static function mundTe(string $roli, string $metoda, string $rruga): bool
    {
        if ($roli === self::ADMINISTRATOR || $metoda === 'GET') {
            return true;
        }
        return $roli === self::STAF_STREHIMORE && $metoda === 'POST' && in_array($rruga, ['/qen', '/kerkesa'], true);
    }
}