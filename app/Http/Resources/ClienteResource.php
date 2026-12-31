<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cliente
 */
class ClienteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'estado' => $this->estado,
            'cidade' => $this->cidade,
            'data_de_nascimento' => $this->data_de_nascimento->format('Y-m-d'),
            'planos' => $this->planos,
        ];
    }
}
