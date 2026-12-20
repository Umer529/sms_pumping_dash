<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('agent', 'manager', 'admin');
    }

    public function rules(): array
    {
        return [
            'range_id' => ['required', 'exists:number_ranges,id'],
            'agent_id' => ['nullable', 'integer'],
            'count' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
