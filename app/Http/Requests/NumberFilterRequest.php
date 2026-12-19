<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NumberFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isActive();
    }

    public function rules(): array
    {
        return [
            'range_id' => ['nullable', 'exists:number_ranges,id'],
            'status' => ['nullable', 'in:free,assigned,test,in_use'],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
