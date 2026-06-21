<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items'         => ['required', 'array', 'min:1'],
            'items.*.name'  => ['required', 'string'],
            'items.*.qty'   => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'integer', 'min:1'],
            'total_amount'  => ['required', 'integer', 'min:1'],
            'currency'      => ['sometimes', 'string', 'size:3'],
        ];
    }
}
