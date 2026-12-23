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
            'agent_id' => ['nullable', 'integer'],
            'client_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:free,assigned,test,in_use'],
            'search' => ['nullable', 'string', 'max:100'],
            // Must cover every choice the Settings page offers.
            'per_page' => ['nullable', 'integer', 'in:25,50,100,500,1000,10000'],
        ];
    }
}
