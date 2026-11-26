<?php
declare(strict_types=1);
namespace App\Interfaces;
use App\Models\OrdemServico;
interface OrdemServicoRepositoryInterface {
    public function listar(int $limite, int $offset, ?int $tecnico_id = null): array;
    public function buscarPorId(int $id): ?OrdemServico;
    public function criar(OrdemServico $o): int;
    public function atualizarStatus(int $id, string $status): bool;
    public function adicionarPeca(int $ordem_id, int $peca_id, int $qtd, float $preco): bool;
    public function calcularTotalPecas(int $ordem_id): float;
}
