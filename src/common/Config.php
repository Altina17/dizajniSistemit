<?php
declare(strict_types=1);

namespace PawRescue\common;


final class Config
{
    private static ?array $vlerat = null;

    public static function merr(string $celesi, mixed $default = null): mixed
    {
        self::$vlerat ??= require __DIR__ . '/../../config/config.php';
        return self::$vlerat[$celesi] ?? $default;
    }
}