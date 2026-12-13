<?php
declare(strict_types=1);
namespace App\Config;
final class Config {
    public static function get(string $chave, string $padrao = ''): string {
        $v = getenv($chave);
        return ($v === false || $v === '') ? $padrao : $v;
    }
}
