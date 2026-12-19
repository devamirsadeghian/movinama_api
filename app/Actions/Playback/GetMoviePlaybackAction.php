<?php

namespace App\Actions\Playback;

use App\Models\Movie;

class GetMoviePlaybackAction
{
    public function execute(int $movieId): Movie
    {
        $movie = Movie::query()
            ->published()
            ->findOrFail($movieId);

        if (empty($movie->video_url)) {
            abort(404);
        }

        return $movie;
    }
}
