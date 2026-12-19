<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMovieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $movieId = $this->route('movie');

        return [
            'title_fa' => ['sometimes', 'required', 'string', 'max:255'],
            'title_en' => ['sometimes', 'required', 'string', 'max:255'],

            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('movies', 'slug')->ignore($movieId),
            ],

            'description' => ['sometimes', 'nullable', 'string'],

            'poster' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'backdrop' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],

            'trailer_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'video_url' => ['sometimes', 'nullable', 'string', 'max:2048'],

            'release_year' => ['sometimes', 'nullable', 'integer', 'between:1888,2100'],
            'duration' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:65535'],

            'imdb_id' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
                Rule::unique('movies', 'imdb_id')->ignore($movieId),
            ],

            'imdb_rating' => ['sometimes', 'nullable', 'numeric', 'between:0,10'],
            'age_rating' => ['sometimes', 'nullable', 'string', 'max:20'],

            'status' => [
                'sometimes',
                'required',
                Rule::in(['draft', 'published', 'archived']),
            ],

            'is_featured' => ['sometimes', 'boolean'],

            'director_id' => [
                'sometimes',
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
