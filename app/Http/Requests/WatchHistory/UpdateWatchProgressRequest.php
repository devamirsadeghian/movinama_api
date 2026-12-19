<?php

namespace App\Http\Requests\WatchHistory;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWatchProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'progress_seconds' => [
                'required',
                'integer',
                'min:0',
            ],
        ];
    }
}
