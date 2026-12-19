<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Genre\ListGenreMoviesAction;
use App\Actions\Genre\ListGenresAction;
use App\Http\Requests\ListGenreMoviesRequest;
use App\Actions\Director\ListDirectorMoviesAction;
use App\Http\Resources\MovieListResource;
use App\Http\Resources\PaginationResource;
use App\Http\Resources\GenreResource;
use App\Support\Keys;
use App\Traits\ApiResponse;

class GenreController
{
    use ApiResponse;

    public function index(ListGenresAction $action)
    {
        $genres = $action->execute();

        return $this->success(
            __('api.genres.list'),
            [
                Keys::genres => GenreResource::collection($genres),
            ]
        );
    }


    public function movies(
        ListGenreMoviesRequest $request,
        string $slug,
        ListGenreMoviesAction $action
    ) {
        $movies = $action->execute(
            $slug,
            $request->validated('per_page', 12)
        );

        return $this->success(
            __('api.genres.movies'),
            [
                Keys::movies => MovieListResource::collection(
                    $movies->getCollection()
                ),
                Keys::pagination => new PaginationResource($movies),

                // پایینی اشتباهه
//                Keys::movies => MovieListResource::collection($movies),
//                Keys::pagination => PaginationResource::collection($movies),
            ]
        );
    }
}
