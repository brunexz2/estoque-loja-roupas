<?php
declare(strict_types=1);
namespace App\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Service\PrecificacaoService;
/** Ferramenta nova: calculadora de precificação e promoção. */
final class PrecificacaoController {
    public function __construct(private PrecificacaoService $service = new PrecificacaoService()) {}
    public function calcular(Request $req): Response {
        return new Response(200, ['data' => $this->service->calcular($req->json())]);
    }
}
