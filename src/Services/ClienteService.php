<?php
declare(strict_types=1);
namespace App\Services;
use App\Interfaces\ClienteRepositoryInterface;
use App\Models\Cliente;
// Service: regras de negocio, validacao. Nao tem SQL aqui.
class ClienteService {
    public function __construct(private ClienteRepositoryInterface $repo) {}
    public function criarCliente(array $dados): int {
        // REGRA REAL: WhatsApp obrigatorio com 11 digitos, CPF com 11 digitos
        $whatsapp = preg_replace('/\D/', '', $dados["whatsapp"] ?? "");
        $cpf = preg_replace('/\D/', '', $dados["cpf"] ?? "");
        if (empty($dados["nome"])) throw new \InvalidArgumentException("Nome e obrigatorio");
        if (strlen($whatsapp) !== 11) throw new \InvalidArgumentException("WhatsApp tem que ter 11 digitos, ex: 91985995059");
        if (strlen($cpf) !== 11) throw new \InvalidArgumentException("CPF tem que ter 11 digitos");
        if (empty($dados["endereco"])) throw new \InvalidArgumentException("Endereco e obrigatorio");
        $cliente = new Cliente(0, $dados["nome"], $whatsapp, $cpf, $dados["endereco"]);
        return $this->repo->criar($cliente);
    }
}
