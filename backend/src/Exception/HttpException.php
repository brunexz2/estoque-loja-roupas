<?php
declare(strict_types=1);
namespace App\Exception;
use RuntimeException;
class HttpException extends RuntimeException {
    /** @param array<string,string> $campos */
    public function __construct(
        public readonly int $status,
        public readonly string $codigo,
        string $mensagem,
        public readonly array $campos = [],
    ) { parent::__construct($mensagem); }
}
