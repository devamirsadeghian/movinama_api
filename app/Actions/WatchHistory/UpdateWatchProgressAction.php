<?php

namespace App\Actions\WatchHistory;

use App\Models\Movie;
use App\Models\User;
use App\Models\WatchHistory;

class UpdateWatchProgressAction
{
    public function execute(
        User $user,
        int $movieId,
        int $progressSeconds
    ): WatchHistory {
        $movie = Movie::query()
            ->published()
            ->findOrFail($movieId);

        $durationSeconds = $movie->duration * 60;

        $progressSeconds = min(
            $progressSeconds,
            $durationSeconds
        );

        $completed = $progressSeconds >= $durationSeconds;

        return WatchHistory::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'movie_id' => $movie->id,
            ],
            [
                'progress_seconds' => $progressSeconds,
                'completed_at' => $completed ? now() : null,
                'last_watched_at' => now(),
            ]
        );
    }
}
