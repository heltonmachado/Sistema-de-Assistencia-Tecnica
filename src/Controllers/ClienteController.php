<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Services\ClienteService;
class ClienteController {
    public function __construct(private ClienteService $service) {}
    public function criar(): void {
        header("Content-Type: application/json; charset=utf-8");
        $dados = json_decode(file_get_contents("php://input"), true) ?? [];
        try {
            $id = $this->service->criarCliente($dados);
            http_response_code(201);
            echo json_encode(["mensagem"=>"Cliente criado","id"=>$id], JSON_UNESCAPED_UNICODE);
        } catch (\InvalidArgumentException $e) {
            http_response_code(400);
            echo json_encode(["erro"=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }
}
