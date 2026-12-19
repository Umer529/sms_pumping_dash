<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PoolImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'range_id' => ['required', 'exists:number_ranges,id'],
            'numbers' => ['required', 'string', 'min:1', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'numbers.required' => 'Please paste numbers, range, or CSV data.',
            'numbers.max' => 'Input exceeds 1M characters.',
        ];
    }
}
