<?php
declare(strict_types=1);
namespace App\Domain;
final class ValidationResult {
    /** @param array<string,string> $erros @param array<string,mixed> $dados */
    public function __construct(
        public readonly array $erros = [],
        public readonly array $dados = [],
    ) {}
    public function valido(): bool { return $this->erros === []; }
}
