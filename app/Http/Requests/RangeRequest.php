<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'country_code' => ['required', 'string', 'size:2'],
            'country_name' => ['required', 'string', 'max:80'],
            'operator' => ['nullable', 'string', 'max:80'],
            'prefix' => ['required', 'string', 'max:8'],
            'currency' => ['required', 'string', 'size:3'],
            'billing_cycle' => ['required', 'in:daily,weekly,biweekly,monthly'],
            'provider_rate' => ['required', 'numeric', 'min:0', 'max:9999.9999'],
            'rate_1_1' => ['required', 'numeric', 'min:0', 'max:9999.9999'],
            'rate_7_1' => ['required', 'numeric', 'min:0', 'max:9999.9999'],
            'rate_7_7' => ['required', 'numeric', 'min:0', 'max:9999.9999'],
            'rate_15_15' => ['required', 'numeric', 'min:0', 'max:9999.9999'],
            'rate_15_30' => ['required', 'numeric', 'min:0', 'max:9999.9999'],
            'rate_30_15' => ['required', 'numeric', 'min:0', 'max:9999.9999'],
            'rate_30_30' => ['required', 'numeric', 'min:0', 'max:9999.9999'],
            'rate_30_45' => ['required', 'numeric', 'min:0', 'max:9999.9999'],
            'rate_30_60' => ['required', 'numeric', 'min:0', 'max:9999.9999'],
            'daily_limit' => ['required', 'integer', 'min:0'],
            'weekly_limit' => ['required', 'integer', 'min:0'],
            'test_number_count' => ['required', 'integer', 'min:0'],
            'memo' => ['nullable', 'string', 'max:255'],
            'active' => ['required', 'boolean'],
            // Optional one-shot pool generation on create; not range columns.
            'gen_count' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'gen_digits' => ['nullable', 'integer', 'min:1', 'max:8'],
        ];
    }
}
