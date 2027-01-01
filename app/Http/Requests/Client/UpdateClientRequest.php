<?php

declare(strict_types=1);

namespace App\Http\Requests\Client;

use App\Http\Requests\Client\Concerns\HasPortugueseAttributeLabels;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    use HasPortugueseAttributeLabels;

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
            'plans' => ['array'],
            'plans.*' => ['integer', Rule::exists('plans', 'id')->withoutTrashed()],
            'name' => ['string'],
            'email' => ['required', 'email', Rule::unique('clients')->ignore($this->route('client'))],
            'phone' => ['string'],
            'state' => ['string'],
            'city' => ['string'],
            'birth_date' => ['string', 'date'],
        ];
    }
}
