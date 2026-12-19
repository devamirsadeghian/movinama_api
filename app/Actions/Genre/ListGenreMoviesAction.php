<?php

namespace App\Actions\Genre;

use App\Models\Genre;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListGenreMoviesAction
{
    public function execute(
        string $slug,
        int $perPage = 12
    ): LengthAwarePaginator {
        $genre = Genre::query()
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        return $genre->movies()
            ->published()
            ->with(['director', 'genres', 'actors'])
            ->latest()
            ->paginate($perPage);
    }
}
