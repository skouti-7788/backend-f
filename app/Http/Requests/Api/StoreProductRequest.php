<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $reference = $this->input('reference');

        if (is_string($reference)) {
            $this->merge(['reference' => Str::upper(trim($reference))]);
        }
    }

    public function rules(): array
    {
        return [
            'reference' => [
                'required',
                'string',
                'max:64',
                Rule::unique('products', 'reference')
                    ->where('user_id', $this->user()->getAuthIdentifier()),
            ],
            'name' => ['required', 'string', 'max:255'],
            'wholesale_price' => [
                'required',
                'string',
                Rule::regex('/\A\d{1,10}(?:\.\d{1,2})?\z/'),
            ],
            'brand' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:128'],
        ];
    }
}
