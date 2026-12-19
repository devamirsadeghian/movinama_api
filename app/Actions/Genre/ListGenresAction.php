<?php

namespace App\Actions\Genre;

use App\Models\Genre;

class ListGenresAction
{
    public function execute()
    {
        return Genre::query()
            ->active()
            ->withCount([
                'movies as movies_count' => function ($query) {
                    $query->published();
                }
            ])
            ->orderBy('sort_order')
            ->get();
    }
}
