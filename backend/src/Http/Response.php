<?php
declare(strict_types=1);
namespace App\Http;
final class Response {
    /** @param array<string,string> $cabecalhos */
    public function __construct(
        public readonly int $status = 200,
        public readonly mixed $dados = null,
        public readonly array $cabecalhos = [],
    ) {}
    public function enviar(): void {
        http_response_code($this->status);
        foreach ($this->cabecalhos as $k => $v) header("$k: $v");
        if ($this->status === 204 || $this->dados === null) return;
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($this->dados, JSON_UNESCAPED_UNICODE);
    }
}
