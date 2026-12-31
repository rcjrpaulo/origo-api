<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Collection;

class ClienteCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Collection<int, ClienteResource> $clientes */
        $clientes = $this->collection;

        return [
            'data' => $clientes->map(function (ClienteResource $cliente) {
                return [
                    'id' => $cliente->id,
                    'nome' => $cliente->nome,
                    'email' => $cliente->email,
                    'telefone' => $cliente->telefone,
                    'estado' => $cliente->estado,
                    'cidade' => $cliente->cidade,
                    'data_de_nascimento' => $cliente->data_de_nascimento->format('Y-m-d'),
                    'pode_deletar' => $cliente->podeDeletar,
                    'planos' => $cliente->planos,
                ];
            }),
            'links' => [
                'self' => 'link-value',
            ],
        ];
    }
}
