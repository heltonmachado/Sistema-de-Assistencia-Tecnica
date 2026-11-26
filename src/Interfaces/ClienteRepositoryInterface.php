<?php
declare(strict_types=1);
namespace App\Interfaces;
use App\Models\Cliente;
interface ClienteRepositoryInterface {
    public function listar(int $limite, int $offset): array;
    public function buscarPorId(int $id): ?Cliente;
    public function criar(Cliente $c): int;
}
