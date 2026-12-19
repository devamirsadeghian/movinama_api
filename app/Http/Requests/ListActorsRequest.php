<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListActorsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:48'],
        ];
    }
}

