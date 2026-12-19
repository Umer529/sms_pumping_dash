<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UnassignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('manager', 'admin');
    }

    public function rules(): array
    {
        return [
            'msisdns' => ['required', 'array', 'min:1', 'max:1000'],
            'msisdns.*' => ['numeric'],
        ];
    }
}
