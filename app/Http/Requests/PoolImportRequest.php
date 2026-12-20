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
            // One of the two must carry the numbers; the controller checks that.
            'numbers' => ['required_without:file', 'nullable', 'string', 'min:1', 'max:1000000'],
            'file' => ['required_without:numbers', 'nullable', 'file', 'mimes:txt,csv', 'max:8192'],
            'agent_payout' => ['nullable', 'numeric', 'min:0', 'max:9999.9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'numbers.required_without' => 'Please paste numbers, range, or CSV data, or choose a file.',
            'numbers.max' => 'Input exceeds 1M characters.',
        ];
    }
}
