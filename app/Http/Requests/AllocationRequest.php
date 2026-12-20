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
            'mode' => ['nullable', 'in:count,all,manual'],
            'count' => ['required_if:mode,count', 'nullable', 'integer', 'min:1', 'max:100000'],
            'msisdns' => ['required_if:mode,manual', 'nullable', 'string', 'max:200000'],
            'payment_term' => ['nullable', 'in:' . implode(',', array_keys(\App\Models\NumberRange::TERMS))],
            'agent_payout' => ['nullable', 'numeric', 'min:0', 'max:9999.9999'],
            'auto_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ];
    }
}
