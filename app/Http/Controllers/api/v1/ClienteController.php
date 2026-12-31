<?php

declare(strict_types=1);

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cliente\StoreClienteRequest;
use App\Http\Requests\Cliente\UpdateClienteRequest;
use App\Http\Resources\ClienteCollection;
use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use Illuminate\Http\JsonResponse;

class ClienteController extends Controller
{
    public function index(): ClienteCollection
    {
        // "planoFree" vem junto porque a coleção calcula "pode_deletar" de cada cliente.
        return new ClienteCollection(Cliente::with(['planos', 'planoFree'])->paginate(30));
    }

    public function store(StoreClienteRequest $request): JsonResponse
    {
        $cliente = Cliente::create($request->validated());

        $cliente->planos()->sync($request->array('planos'));

        return response()->json($cliente);
    }

    public function show(Cliente $cliente): ClienteResource
    {
        return new ClienteResource($cliente->load('planos'));
    }

    public function update(UpdateClienteRequest $request, Cliente $cliente): JsonResponse
    {
        $cliente->update($request->validated());

        $cliente->planos()->sync($request->array('planos'));

        return response()->json($cliente);
    }

    public function destroy(Cliente $cliente): JsonResponse
    {
        if (! $cliente->podeDeletar) {
            return response()->json(['errors' => ['Impossível deletar um cliente de plano Free do estado de São Paulo']], 403);
        }

        $cliente->delete();

        return response()->json(null, 204);
    }
}
