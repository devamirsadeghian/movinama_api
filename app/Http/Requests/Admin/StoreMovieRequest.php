<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMovieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title_fa' => ['required', 'string', 'max:255'],
            'title_en' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:movies,slug'],

            'description' => ['nullable', 'string'],

            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'backdrop' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],

            'trailer_url' => ['nullable', 'string', 'max:2048'],
            'video_url' => ['nullable', 'string', 'max:2048'],

            'release_year' => ['nullable', 'integer', 'between:1888,2100'],
            'duration' => ['nullable', 'integer', 'min:1', 'max:65535'],

            'imdb_id' => [
                'nullable',
                'string',
                'max:20',
                'unique:movies,imdb_id',
            ],

            'imdb_rating' => ['nullable', 'numeric', 'between:0,10'],
            'age_rating' => ['nullable', 'string', 'max:20'],

            'status' => [
                'required',
                Rule::in(['draft', 'published', 'archived']),
            ],

            'is_featured' => ['sometimes', 'boolean'],

            'director_id' => [
                'nullable',
                'integer',
                'exists:directors,id',
            ],

            'genre_ids' => ['sometimes', 'array'],
            'genre_ids.*' => ['integer', 'distinct', 'exists:genres,id'],

            'actor_ids' => ['sometimes', 'array'],
            'actor_ids.*' => ['integer', 'distinct', 'exists:actors,id'],
        ];
    }
}
