<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Services\OrdemServicoService;
use App\Interfaces\OrdemServicoRepositoryInterface;
class OrdemServicoController {
    public function __construct(private OrdemServicoService $service, private OrdemServicoRepositoryInterface $repo) {}
    public function listar(): void {
        header("Content-Type: application/json; charset=utf-8");
        // PORQUE tecnico_id na query: tecnico so ve as ordens dele
        $tecnico_id = isset($_GET["tecnico_id"]) ? (int)$_GET["tecnico_id"] : null;
        $pagina = (int)($_GET["pagina"] ?? 1);
        $limite = 20; $offset = ($pagina - 1) * $limite;
        $ordens = $this->repo->listar($limite, $offset, $tecnico_id);
        $dados = array_map(fn($o) => $o->toArray(), $ordens);
        http_response_code(200);
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    }
    public function criar(): void {
        header("Content-Type: application/json; charset=utf-8");
        $dados = json_decode(file_get_contents("php://input"), true) ?? [];
        try {
            $id = $this->service->criarOrdem($dados);
            http_response_code(201);
            echo json_encode(["mensagem"=>"Ordem criada","id"=>$id], JSON_UNESCAPED_UNICODE);
        } catch (\InvalidArgumentException $e) {
            http_response_code(400);
            echo json_encode(["erro"=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }
    public function atualizarStatus(): void {
        header("Content-Type: application/json; charset=utf-8");
        $dados = json_decode(file_get_contents("php://input"), true) ?? [];
        $id = (int)($_GET["id"] ?? 0);
        try {
            $this->service->atualizarStatus($id, $dados["status"] ?? "");
            http_response_code(200);
            echo json_encode(["mensagem"=>"Status atualizado"], JSON_UNESCAPED_UNICODE);
        } catch (\InvalidArgumentException $e) {
            http_response_code(400);
            echo json_encode(["erro"=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }
    public function adicionarPeca(): void {
        header("Content-Type: application/json; charset=utf-8");
        $dados = json_decode(file_get_contents("php://input"), true) ?? [];
        try {
            $this->service->adicionarPecaNaOrdem((int)$dados["ordem_id"], (int)$dados["peca_id"], (int)($dados["quantidade"] ?? 1));
            http_response_code(200);
            echo json_encode(["mensagem"=>"Peca adicionada e estoque baixado"], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            http_response_code(400);
            echo json_encode(["erro"=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }
}
