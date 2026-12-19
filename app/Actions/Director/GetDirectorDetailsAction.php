<?php

namespace App\Actions\Director;

use App\Models\Director;

class GetDirectorDetailsAction
{
    public function execute(int $id): Director
    {
        return Director::query()
            ->withCount([
                'movies as movies_count' => function ($query) {
                    $query->published();
                }
            ])
            ->findOrFail($id);
    }
}
