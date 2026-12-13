<?php
declare(strict_types=1);
namespace App\Database;
use App\Config\Config;
use PDO;
final class Connection {
    public static function criar(): PDO {
        $driver = strtolower(Config::get('DB_DRIVER', 'mysql'));
        $opcoes = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if ($driver === 'sqlite') {
            $caminho = Config::get('DB_PATH', __DIR__ . '/../../database/estoque.sqlite');
            $pdo = new PDO('sqlite:' . $caminho, null, null, $opcoes);
            $pdo->exec('PRAGMA foreign_keys = ON');
            return $pdo;
        }
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            Config::get('DB_HOST', 'mysql'), Config::get('DB_PORT', '3306'),
            Config::get('DB_NAME', 'estoque_roupas'));
        return new PDO($dsn, Config::get('DB_USER', 'estoque_user'),
            Config::get('DB_PASS', 'estoque_pass'), $opcoes);
    }
    public static function driver(PDO $pdo): string {
        return (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }
}
