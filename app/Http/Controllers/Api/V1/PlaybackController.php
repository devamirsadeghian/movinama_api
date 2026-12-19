<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Playback\GetMoviePlaybackAction;
use App\Http\Resources\MoviePlaybackResource;
use App\Traits\ApiResponse;

class PlaybackController
{
    use ApiResponse;

    public function show(
        int $movieId,
        GetMoviePlaybackAction $action
    ) {
        $movie = $action->execute($movieId);

        return $this->success(
            __('api.playback.details'),
            [
                'playback' => new MoviePlaybackResource($movie),
            ]
        );
    }
}
