<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListMoviesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'string', 'exists:genres,slug'],
            'year' => ['nullable', 'integer', 'min:1888', 'max:2100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ];
    }
}
