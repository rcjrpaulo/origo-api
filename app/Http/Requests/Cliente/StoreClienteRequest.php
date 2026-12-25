<?php

namespace App\Http\Requests\Cliente;

use Illuminate\Foundation\Http\FormRequest;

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
            'nome' => ['required', 'string'],
            'email' => ['required', 'email', 'unique:clientes'],
            'telefone' => ['required', 'string'],
            'estado' => ['required', 'string'],
            'cidade' => ['required', 'string'],
            'data_de_nascimento' => ['required'],
        ];
    }
}
