<?php
declare(strict_types=1);
// Teste unitario real: WhatsApp tem que ter 11 digitos, CPF 11 digitos
require __DIR__ . "/../src/Interfaces/ClienteRepositoryInterface.php";
require __DIR__ . "/../src/Models/Cliente.php";
require __DIR__ . "/../src/Services/ClienteService.php";
use App\Services\ClienteService;
class FakeClienteRepo implements App\Interfaces\ClienteRepositoryInterface {
    public function listar(int $l,int $o): array { return []; }
    public function buscarPorId(int $id): ?App\Models\Cliente { return null; }
    public function criar(App\Models\Cliente $c): int { return 1; }
}
$service = new ClienteService(new FakeClienteRepo());
// Teste 1: WhatsApp curto deve falhar
try { $service->criarCliente(["nome"=>"Joao","whatsapp"=>"123","cpf"=>"11144477735","endereco"=>"Rua A"]); echo "FALHOU WhatsApp\n"; } catch (InvalidArgumentException $e) { echo "PASSOU WhatsApp: ".$e->getMessage()."\n"; }
// Teste 2: CPF curto deve falhar
try { $service->criarCliente(["nome"=>"Joao","whatsapp"=>"91987654321","cpf"=>"123","endereco"=>"Rua A"]); echo "FALHOU CPF\n"; } catch (InvalidArgumentException $e) { echo "PASSOU CPF: ".$e->getMessage()."\n"; }
// Teste 3: Dados corretos deve criar
$id = $service->criarCliente(["nome"=>"Joao Silva","whatsapp"=>"91987654321","cpf"=>"11144477735","endereco"=>"Rua Dr Henrique 8, Belem"]);
echo "PASSOU criar cliente id $id\n";
