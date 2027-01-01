<?php

declare(strict_types=1);

namespace App\Http\Requests\Client\Concerns;

trait HasPortugueseAttributeLabels
{
    /**
     * Field names shown to the user inside the validation messages. origo-web displays
     * these messages as they are, so the labels stay in Portuguese.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'plans' => 'planos',
            'plans.*' => 'planos.:index',
            'name' => 'nome',
            'phone' => 'telefone',
            'state' => 'estado',
            'city' => 'cidade',
            'birth_date' => 'data de nascimento',
        ];
    }
}
