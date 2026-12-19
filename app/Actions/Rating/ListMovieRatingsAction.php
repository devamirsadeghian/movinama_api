<?php

namespace App\Actions\Rating;

use App\Models\Movie;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListMovieRatingsAction
{
    public function execute(
        int $movieId,
        int $perPage = 12
    ): array {
        $movie = Movie::query()
            ->published()
            ->findOrFail($movieId);

        $ratings = $movie->ratings()
            ->with('user:id,name,username')
            ->latest()
            ->paginate($perPage);

        return [
            'ratings' => $ratings,
            'average_rating' => round(
                (float) $movie->ratings()->avg('rating'),
                1
            ),
            'ratings_count' => $movie->ratings()->count(),
        ];
    }
}
