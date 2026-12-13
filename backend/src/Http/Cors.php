<?php
declare(strict_types=1);
namespace App\Http;
use App\Config\Config;
final class Cors {
    public static function aplicar(Request $req): ?Response {
        $origens = array_map('trim', explode(',', Config::get(
            'CORS_ALLOWED_ORIGINS', 'http://localhost:8080,http://127.0.0.1:8080')));
        $origem = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origem !== '' && in_array($origem, $origens, true)) {
            header('Access-Control-Allow-Origin: ' . $origem);
            header('Vary: Origin');
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type');
        }
        return $req->metodo === 'OPTIONS' ? new Response(204) : null;
    }
}
