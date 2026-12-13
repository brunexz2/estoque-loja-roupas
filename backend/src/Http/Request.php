<?php
declare(strict_types=1);
namespace App\Http;
use App\Exception\HttpException;
final class Request {
    /** @param array<string,string> $query */
    public function __construct(
        public readonly string $metodo,
        public readonly string $caminho,
        public readonly array $query = [],
        private string $corpoBruto = '',
        private string $contentType = '',
    ) {}
    public static function daRequisicaoAtual(): self {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            '/' . trim($uri, '/') === '/' ? '/' : '/' . trim($uri, '/'),
            $_GET,
            (string) file_get_contents('php://input'),
            (string) ($_SERVER['CONTENT_TYPE'] ?? ''),
        );
    }
    public function queryInt(string $chave, int $padrao): int {
        $v = filter_var($this->query[$chave] ?? null, FILTER_VALIDATE_INT);
        return $v === false ? $padrao : $v;
    }
    public function queryTexto(string $chave): string {
        return trim((string)($this->query[$chave] ?? ''));
    }
    /** @return array<string,mixed> */
    public function json(): array {
        if (trim($this->corpoBruto) === '') return [];
        if ($this->contentType !== '' && !str_contains($this->contentType, 'application/json'))
            throw new HttpException(415, 'unsupported_media_type', 'Envie o corpo em JSON.');
        $dados = json_decode($this->corpoBruto, true);
        if (!is_array($dados))
            throw new HttpException(400, 'invalid_json', 'JSON inválido.');
        return $dados;
    }
}
