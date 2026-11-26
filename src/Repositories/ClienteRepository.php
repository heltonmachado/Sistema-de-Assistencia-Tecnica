<?php
declare(strict_types=1);
namespace App\Repositories;
use App\Interfaces\ClienteRepositoryInterface;
use App\Models\Cliente;
use PDO;
// Repository: UNICO lugar com SQL de cliente. Se trocar MySQL por NoSQL, troca so aqui.
class ClienteRepository implements ClienteRepositoryInterface {
    public function __construct(private PDO $pdo) {}
    public function listar(int $limite, int $offset): array {
        // PORQUE listar colunas: nunca SELECT *, traz so o que precisa e escala
        $stmt = $this->pdo->prepare("SELECT id, nome, whatsapp, cpf, endereco FROM cliente ORDER BY id DESC LIMIT :limite OFFSET :offset");
        $stmt->bindValue(":limite", $limite, PDO::PARAM_INT);
        $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();
        $lista = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $lista[] = new Cliente((int)$r["id"], $r["nome"], $r["whatsapp"], $r["cpf"], $r["endereco"]);
        return $lista;
    }
    public function buscarPorId(int $id): ?Cliente {
        $stmt = $this->pdo->prepare("SELECT id, nome, whatsapp, cpf, endereco FROM cliente WHERE id = :id");
        $stmt->execute(["id"=>$id]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ? new Cliente((int)$r["id"], $r["nome"], $r["whatsapp"], $r["cpf"], $r["endereco"]) : null;
    }
    public function criar(Cliente $c): int {
        // PORQUE prepare: evita SQL Injection
        $stmt = $this->pdo->prepare("INSERT INTO cliente (nome, whatsapp, cpf, endereco) VALUES (:nome, :whatsapp, :cpf, :endereco)");
        $stmt->execute(["nome"=>$c->nome,"whatsapp"=>$c->whatsapp,"cpf"=>$c->cpf,"endereco"=>$c->endereco]);
        return (int)$this->pdo->lastInsertId();
    }
}
