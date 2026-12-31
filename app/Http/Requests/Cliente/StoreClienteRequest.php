<?php

declare(strict_types=1);

namespace App\Http\Requests\Cliente;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClienteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'planos' => ['array'],
            'planos.*' => ['integer', Rule::exists('planos', 'id')->withoutTrashed()],
            'nome' => ['required', 'string'],
            'email' => ['required', 'email', 'unique:clientes'],
            'telefone' => ['required', 'string'],
            'estado' => ['required', 'string'],
            'cidade' => ['required', 'string'],
            'data_de_nascimento' => ['required', 'date'],
        ];
    }
}
