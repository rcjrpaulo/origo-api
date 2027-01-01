<?php

declare(strict_types=1);

namespace App\Http\Requests\Client;

use App\Http\Requests\Client\Concerns\HasPortugueseAttributeLabels;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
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
            'name' => ['required', 'string'],
            'email' => ['required', 'email', 'unique:clients'],
            'phone' => ['required', 'string'],
            'state' => ['required', 'string'],
            'city' => ['required', 'string'],
            'birth_date' => ['required', 'date'],
        ];
    }
}
