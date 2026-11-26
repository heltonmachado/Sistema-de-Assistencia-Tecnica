<?php
declare(strict_types=1);
namespace App\Router;
// Router: interpreta caminho e metodo, encaminha para Controller certo
class Router {
    public function dispatch(string $metodo, string $rota, $ordemController, $clienteController): void {
        if ($rota === "/ordens" && $metodo === "GET") { $ordemController->listar(); return; }
        if ($rota === "/ordens" && $metodo === "POST") { $ordemController->criar(); return; }
        if ($rota === "/ordens/status" && $metodo === "PUT") { $ordemController->atualizarStatus(); return; }
        if ($rota === "/ordens/peca" && $metodo === "POST") { $ordemController->adicionarPeca(); return; }
        if ($rota === "/clientes" && $metodo === "POST") { $clienteController->criar(); return; }
        http_response_code(404);
        header("Content-Type: application/json");
        echo json_encode(["erro"=>"Rota nao encontrada"]);
    }
}
