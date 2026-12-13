<?php
declare(strict_types=1);
spl_autoload_register(static function (string $classe): void {
    $prefixo = 'App\\';
    if (!str_starts_with($classe, $prefixo)) return;
    $relativo = str_replace('\\', '/', substr($classe, strlen($prefixo))) . '.php';
    $arquivo = __DIR__ . '/' . $relativo;
    if (is_file($arquivo)) require_once $arquivo;
});
