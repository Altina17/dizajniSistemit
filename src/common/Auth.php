<?php
declare(strict_types=1);

namespace PawRescue\common;

final class Auth
{
    public static function lejohet(?string $token): bool
    {
        return $token !== null && hash_equals((string) Config::merr('api_token'), $token);
    }
}