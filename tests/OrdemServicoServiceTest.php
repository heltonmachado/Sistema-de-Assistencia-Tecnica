<?php
declare(strict_types=1);
// Teste real: nao pode pular de AGUARDANDO para ENTREGUE, estoque insuficiente bloqueia
require __DIR__ . "/../src/Interfaces/OrdemServicoRepositoryInterface.php";
require __DIR__ . "/../src/Models/OrdemServico.php";
require __DIR__ . "/../src/Models/Peca.php";
require __DIR__ . "/../src/Repositories/PecaRepository.php";
require __DIR__ . "/../src/Services/OrdemServicoService.php";
use App\Services\OrdemServicoService;
class FakeOrdemRepo implements App\Interfaces\OrdemServicoRepositoryInterface {
    public function listar(int $l,int $o, ?int $t=null): array { return []; }
    public function buscarPorId(int $id): ?App\Models\OrdemServico { return new App\Models\OrdemServico($id, "OS-2026-001", 1, 1, "Micro-ondas","LG","MS3047","Nao esquenta","AGUARDANDO",80.0); }
    public function criar(App\Models\OrdemServico $o): int { return 1; }
    public function atualizarStatus(int $id,string $s): bool { return true; }
    public function adicionarPeca(int $o,int $p,int $q,float $v): bool { return true; }
    public function calcularTotalPecas(int $o): float { return 45.0; }
}
$pdo = new PDO("sqlite::memory:");
$pecaRepo = new class($pdo) extends App\Repositories\PecaRepository {
    public function buscarPorId(int $id): ?App\Models\Peca { return new App\Models\Peca(1,"Membrana",20,45,0); }
};
$service = new OrdemServicoService(new FakeOrdemRepo(), $pecaRepo, $pdo);
// Teste transicao proibida
echo $service->validarTransicao("AGUARDANDO","ENTREGUE") ? "FALHOU transicao\n" : "PASSOU transicao bloqueada AGUARDANDO->ENTREGUE\n";
echo $service->validarTransicao("AGUARDANDO","EM_CONSERTO") ? "PASSOU transicao permitida AGUARDANDO->EM_CONSERTO\n" : "FALHOU transicao permitida\n";
// Teste estoque
try { $service->adicionarPecaNaOrdem(1,1,1); echo "FALHOU estoque\n"; } catch (Throwable $e) { echo "PASSOU estoque: ".$e->getMessage()."\n"; }
// Teste total = mao de obra 80 + pecas 45 = 125
$total = $service->calcularValorTotal(1);
echo ($total == 125.0) ? "PASSOU total R$ $total (80 + 45)\n" : "FALHOU total $total\n";
