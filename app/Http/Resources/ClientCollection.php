<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Collection;

class ClientCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Collection<int, ClientResource> $clients */
        $clients = $this->collection;

        return [
            'data' => $clients->map(function (ClientResource $client) {
                return [
                    'id' => $client->id,
                    'name' => $client->name,
                    'email' => $client->email,
                    'phone' => $client->phone,
                    'state' => $client->state,
                    'city' => $client->city,
                    'birth_date' => $client->birth_date->format('Y-m-d'),
                    'can_delete' => $client->canDelete,
                    'plans' => $client->plans,
                ];
            }),
            'links' => [
                'self' => 'link-value',
            ],
        ];
    }
}
