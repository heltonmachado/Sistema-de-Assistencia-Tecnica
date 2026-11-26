<?php
declare(strict_types=1);
namespace App\Services;
use App\Interfaces\OrdemServicoRepositoryInterface;
use App\Models\OrdemServico;
use App\Repositories\PecaRepository;
use PDO;
// Service Ordem: regras reais da Assistech
class OrdemServicoService {
    // Transicoes permitidas - nao pode pular de AGUARDANDO para ENTREGUE sem passar por PRONTO
    private array $transicoes = [
        "AGUARDANDO" => ["EM_CONSERTO","CANCELADO"],
        "EM_CONSERTO" => ["AGUARDANDO_PECA","PRONTO","CANCELADO"],
        "AGUARDANDO_PECA" => ["EM_CONSERTO","PRONTO","CANCELADO"],
        "PRONTO" => ["ENTREGUE","CANCELADO"],
        "ENTREGUE" => [],
        "CANCELADO" => [],
    ];
    public function __construct(
        private OrdemServicoRepositoryInterface $repo,
        private PecaRepository $pecaRepo,
        private PDO $pdo
    ) {}
    public function criarOrdem(array $dados): int {
        if (empty($dados["cliente_id"]) || empty($dados["tecnico_id"])) throw new \InvalidArgumentException("Cliente e tecnico sao obrigatorios");
        if (empty($dados["tipo_aparelho"]) || empty($dados["defeito"])) throw new \InvalidArgumentException("Tipo de aparelho e defeito sao obrigatorios");
        // Numero automatico: OS-2026-XXX
        $numero = "OS-" . date("Y") . "-" . str_pad((string)random_int(1, 999), 3, "0", STR_PAD_LEFT);
        $ordem = new OrdemServico(0, $numero, (int)$dados["cliente_id"], (int)$dados["tecnico_id"], $dados["tipo_aparelho"], $dados["marca"] ?? "", $dados["modelo"] ?? "", $dados["defeito"], "AGUARDANDO", (float)($dados["valor_mao_obra"] ?? 0));
        return $this->repo->criar($ordem);
    }
    public function atualizarStatus(int $id, string $novoStatus): bool {
        $ordem = $this->repo->buscarPorId($id);
        if (!$ordem) throw new \InvalidArgumentException("Ordem nao encontrada");
        $permitidos = $this->transicoes[$ordem->status] ?? [];
        // PORQUE valida transicao: impede pular de AGUARDANDO para ENTREGUE
        if (!in_array($novoStatus, $permitidos, true)) {
            throw new \InvalidArgumentException("Nao pode ir de {$ordem->status} para $novoStatus");
        }
        return $this->repo->atualizarStatus($id, $novoStatus);
    }
    public function adicionarPecaNaOrdem(int $ordem_id, int $peca_id, int $qtd): bool {
        // REGRA REAL: se estoque 0, nao deixa usar peca, retorna 400
        $peca = $this->pecaRepo->buscarPorId($peca_id);
        if (!$peca) throw new \InvalidArgumentException("Peca nao encontrada");
        if ($peca->estoque < $qtd) throw new \InvalidArgumentException("Estoque insuficiente para {$peca->nome}. Estoque atual: {$peca->estoque}");
        // Transacao: baixa estoque + adiciona na ordem juntos, se falhar desfaz tudo
        $this->pdo->beginTransaction();
        try {
            $ok = $this->pecaRepo->baixarEstoque($peca_id, $qtd);
            if (!$ok) throw new \Exception("Falha ao baixar estoque");
            $this->repo->adicionarPeca($ordem_id, $peca_id, $qtd, $peca->preco_venda);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    public function calcularValorTotal(int $ordem_id): float {
        $ordem = $this->repo->buscarPorId($ordem_id);
        if (!$ordem) return 0;
        // REGRA REAL: total = mao de obra + soma das pecas
        $totalPecas = $this->repo->calcularTotalPecas($ordem_id);
        return $ordem->valor_mao_obra + $totalPecas;
    }
    public function registrarPagamento(int $ordem_id, string $forma, float $valor): array {
        // REGRA REAL: PIX gera codigo, se nao pagar fica PENDENTE
        if (!in_array($forma, ["PIX","DINHEIRO","CARTAO"], true)) throw new \InvalidArgumentException("Forma de pagamento invalida");
        $codigoPix = $forma === "PIX" ? "PIX-OS-" . $ordem_id . "-ASSISTECH-" . random_int(1000, 9999) : null;
        $stmt = $this->pdo->prepare("INSERT INTO pagamento (ordem_id, forma, valor_total, status_pagamento, codigo_pix) VALUES (:ordem, :forma, :valor, :status, :pix)");
        $stmt->execute(["ordem"=>$ordem_id,"forma"=>$forma,"valor"=>$valor,"status"=>"PENDENTE","pix"=>$codigoPix]);
        return ["ordem_id"=>$ordem_id,"forma"=>$forma,"valor_total"=>$valor,"status_pagamento"=>"PENDENTE","codigo_pix"=>$codigoPix];
    }
    public function validarTransicao(string $de, string $para): bool {
        return in_array($para, $this->transicoes[$de] ?? [], true);
    }
}
