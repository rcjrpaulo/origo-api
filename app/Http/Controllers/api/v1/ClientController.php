<?php

declare(strict_types=1);

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreClientRequest;
use App\Http\Requests\Client\UpdateClientRequest;
use App\Http\Resources\ClientCollection;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use Illuminate\Http\JsonResponse;

class ClientController extends Controller
{
    public function index(): ClientCollection
    {
        // "freePlan" comes along because the collection computes "can_delete" for each client.
        return new ClientCollection(Client::with(['plans', 'freePlan'])->paginate(30));
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        $client = Client::create($request->validated());

        $client->plans()->sync($request->array('plans'));

        return response()->json($client);
    }

    public function show(Client $client): ClientResource
    {
        return new ClientResource($client->load('plans'));
    }

    public function update(UpdateClientRequest $request, Client $client): JsonResponse
    {
        $client->update($request->validated());

        $client->plans()->sync($request->array('plans'));

        return response()->json($client);
    }

    public function destroy(Client $client): JsonResponse
    {
        if (! $client->canDelete) {
            return response()->json(['errors' => ['Impossível deletar um cliente de plano Free do estado de São Paulo']], 403);
        }

        $client->delete();

        return response()->json(null, 204);
    }
}
