<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Watchlist\ListWatchlistAction;
use App\Actions\Watchlist\AddMovieToWatchlistAction;
use App\Actions\Watchlist\RemoveMovieFromWatchlistAction;
use App\Http\Requests\Watchlist\ListWatchlistRequest;
use App\Http\Resources\MovieListResource;
use App\Http\Resources\PaginationResource;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class WatchlistController
{
    use ApiResponse;


    public function index(
        ListWatchlistRequest $request,
        ListWatchlistAction $action
    ) {
        $movies = $action->execute(
            $request->user(),
            $request->validated('per_page', 12)
        );

        return $this->success(
            __('api.watchlist.list'),
            [
                'movies' => MovieListResource::collection(
                    $movies->getCollection()
                ),
                'pagination' => new PaginationResource($movies),
            ]
        );
    }



    public function store(
        Request $request,
        int $movieId,
        AddMovieToWatchlistAction $action
    ) {
        $movie = $action->execute(
            $request->user(),
            $movieId
        );

        return $this->success(
            __('api.watchlist.added'),
            [
                'movie' => new MovieListResource($movie),
            ]
        );
    }



    public function destroy(
        Request $request,
        int $movieId,
        RemoveMovieFromWatchlistAction $action
    ) {
        $action->execute(
            $request->user(),
            $movieId
        );

        return $this->success(
            __('api.watchlist.removed')
        );
    }
}
