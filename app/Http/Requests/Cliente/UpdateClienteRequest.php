<?php

declare(strict_types=1);

namespace App\Http\Requests\Cliente;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClienteRequest extends FormRequest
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
            'nome' => ['string'],
            'email' => ['required', 'email', Rule::unique('clientes')->ignore($this->route('cliente'))],
            'telefone' => ['string'],
            'estado' => ['string'],
            'cidade' => ['string'],
            'data_de_nascimento' => ['string', 'date'],
        ];
    }
}
