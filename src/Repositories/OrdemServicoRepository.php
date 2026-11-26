<?php
declare(strict_types=1);
namespace App\Repositories;
use App\Interfaces\OrdemServicoRepositoryInterface;
use App\Models\OrdemServico;
use PDO;
class OrdemServicoRepository implements OrdemServicoRepositoryInterface {
    public function __construct(private PDO $pdo) {}
    public function listar(int $limite, int $offset, ?int $tecnico_id = null): array {
        // PORQUE filtro por tecnico: tecnico so ve as ordens dele, dono ve tudo (tecnico_id null = dono)
        if ($tecnico_id) {
            $stmt = $this->pdo->prepare("SELECT id, numero, cliente_id, tecnico_id, tipo_aparelho, marca, modelo, defeito, status, valor_mao_obra FROM ordem_servico WHERE tecnico_id = :tec ORDER BY id DESC LIMIT :limite OFFSET :offset");
            $stmt->bindValue(":tec", $tecnico_id, PDO::PARAM_INT);
        } else {
            $stmt = $this->pdo->prepare("SELECT id, numero, cliente_id, tecnico_id, tipo_aparelho, marca, modelo, defeito, status, valor_mao_obra FROM ordem_servico ORDER BY id DESC LIMIT :limite OFFSET :offset");
        }
        $stmt->bindValue(":limite", $limite, PDO::PARAM_INT);
        $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();
        $lista = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $lista[] = new OrdemServico((int)$r["id"], $r["numero"], (int)$r["cliente_id"], (int)$r["tecnico_id"], $r["tipo_aparelho"], $r["marca"], $r["modelo"], $r["defeito"], $r["status"], (float)$r["valor_mao_obra"]);
        return $lista;
    }
    public function buscarPorId(int $id): ?OrdemServico {
        $stmt = $this->pdo->prepare("SELECT id, numero, cliente_id, tecnico_id, tipo_aparelho, marca, modelo, defeito, status, valor_mao_obra FROM ordem_servico WHERE id = :id");
        $stmt->execute(["id"=>$id]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ? new OrdemServico((int)$r["id"], $r["numero"], (int)$r["cliente_id"], (int)$r["tecnico_id"], $r["tipo_aparelho"], $r["marca"], $r["modelo"], $r["defeito"], $r["status"], (float)$r["valor_mao_obra"]) : null;
    }
    public function criar(OrdemServico $o): int {
        $stmt = $this->pdo->prepare("INSERT INTO ordem_servico (numero, cliente_id, tecnico_id, tipo_aparelho, marca, modelo, defeito, status, valor_mao_obra) VALUES (:numero, :cliente_id, :tecnico_id, :tipo, :marca, :modelo, :defeito, :status, :valor)");
        $stmt->execute(["numero"=>$o->numero,"cliente_id"=>$o->cliente_id,"tecnico_id"=>$o->tecnico_id,"tipo"=>$o->tipo_aparelho,"marca"=>$o->marca,"modelo"=>$o->modelo,"defeito"=>$o->defeito,"status"=>$o->status,"valor"=>$o->valor_mao_obra]);
        return (int)$this->pdo->lastInsertId();
    }
    public function atualizarStatus(int $id, string $status): bool {
        // PORQUE WHERE id: sem WHERE mudaria todas as ordens
        $stmt = $this->pdo->prepare("UPDATE ordem_servico SET status = :status WHERE id = :id");
        return $stmt->execute(["status"=>$status,"id"=>$id]);
    }
    public function adicionarPeca(int $ordem_id, int $peca_id, int $qtd, float $preco): bool {
        // PORQUE transacao em Service: se der erro no estoque, desfaz tudo
        $stmt = $this->pdo->prepare("INSERT INTO ordem_peca (ordem_id, peca_id, quantidade, preco_venda_na_epoca) VALUES (:ordem, :peca, :qtd, :preco)");
        return $stmt->execute(["ordem"=>$ordem_id,"peca"=>$peca_id,"qtd"=>$qtd,"preco"=>$preco]);
    }
    public function calcularTotalPecas(int $ordem_id): float {
        $stmt = $this->pdo->prepare("SELECT COALESCE(SUM(preco_venda_na_epoca * quantidade), 0) as total FROM ordem_peca WHERE ordem_id = :id");
        $stmt->execute(["id"=>$ordem_id]);
        return (float)$stmt->fetchColumn();
    }
}
