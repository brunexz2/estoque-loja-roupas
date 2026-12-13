<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/autoload.php';
use App\Config\Config;
use App\Database\Connection;

$tentativas = 30;
while (true) {
    try { $pdo = Connection::criar(); break; }
    catch (Throwable $e) {
        if (--$tentativas <= 0) throw $e;
        fwrite(STDOUT, "Aguardando banco de dados...\n");
        sleep(2);
    }
}
$driver = Connection::driver($pdo);
$arquivo = __DIR__ . '/../database/' . ($driver === 'sqlite' ? 'schema.sql' : 'schema.mysql.sql');
$sql = (string) file_get_contents($arquivo);
// Remove comentários de linha para poder separar os comandos por ';'
$linhas = array_filter(explode("\n", $sql), fn($l) => !str_starts_with(trim($l), '--'));
foreach (array_filter(array_map('trim', explode(';', implode("\n", $linhas)))) as $comando) {
    $pdo->exec($comando);
}
fwrite(STDOUT, "Banco inicializado ($driver): produtos e movimentacoes prontas.\n");
