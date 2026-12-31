<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ClienteCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection->map(function ($collection) {
                return [
                    'id' => $collection->id,
                    'nome' => $collection->nome,
                    'email' => $collection->email,
                    'telefone' => $collection->telefone,
                    'estado' => $collection->estado,
                    'cidade' => $collection->cidade,
                    'data_de_nascimento' => $collection->data_de_nascimento->format('Y-m-d'),
                    'pode_deletar' => $collection->podeDeletar,
                    'planos' => $collection->planos,
                ];
            }),
            'links' => [
                'self' => 'link-value',
            ],
        ];
    }
}
