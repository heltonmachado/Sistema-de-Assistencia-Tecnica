<?php
declare(strict_types=1);
namespace App\Repositories;
use App\Models\Peca;
use PDO;
class PecaRepository {
    public function __construct(private PDO $pdo) {}
    public function buscarPorId(int $id): ?Peca {
        $stmt = $this->pdo->prepare("SELECT id, nome, preco_custo, preco_venda, estoque FROM peca WHERE id = :id");
        $stmt->execute(["id"=>$id]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ? new Peca((int)$r["id"], $r["nome"], (float)$r["preco_custo"], (float)$r["preco_venda"], (int)$r["estoque"]) : null;
    }
    public function baixarEstoque(int $id, int $qtd): bool {
        // PORQUE checa estoque > 0 no UPDATE: evita estoque negativo com 2 tecnicos ao mesmo tempo
        $stmt = $this->pdo->prepare("UPDATE peca SET estoque = estoque - :qtd WHERE id = :id AND estoque >= :qtd");
        $stmt->execute(["qtd"=>$qtd,"id"=>$id]);
        return $stmt->rowCount() > 0;
    }
    public function listar(): array {
        $stmt = $this->pdo->query("SELECT id, nome, preco_custo, preco_venda, estoque FROM peca ORDER BY nome ASC");
        $lista = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $lista[] = new Peca((int)$r["id"], $r["nome"], (float)$r["preco_custo"], (float)$r["preco_venda"], (int)$r["estoque"]);
        return $lista;
    }
}
