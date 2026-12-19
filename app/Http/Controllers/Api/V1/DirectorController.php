<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Director\GetDirectorDetailsAction;
use App\Actions\Director\ListDirectorsAction;
use App\Actions\Director\ListDirectorMoviesAction;
use App\Http\Requests\ListDirectorMoviesRequest;
use App\Http\Resources\DirectorResource;
use App\Http\Resources\MovieListResource;
use App\Http\Resources\PaginationResource;
use App\Support\Keys;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class DirectorController
{
    use ApiResponse;

    public function index(
        Request $request,
        ListDirectorsAction $action
    ) {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:48'],
        ]);

        $directors = $action->execute(
            $validated['search'] ?? null,
            $validated['per_page'] ?? 12
        );

        return $this->success(
            __('api.directors.list'),
            [
                Keys::directors => DirectorResource::collection(
                    $directors->getCollection()
                ),
                'pagination' => new PaginationResource($directors),
            ]
        );
    }



    public function show(
        int $id,
        GetDirectorDetailsAction $action
    ) {
        $director = $action->execute($id);

        return $this->success(
            __('api.directors.details'),
            [
                'director' => new DirectorResource($director),
            ]
        );
    }


    public function movies(
        ListDirectorMoviesRequest $request,
        int $id,
        ListDirectorMoviesAction $action
    ) {
        $movies = $action->execute(
            $id,
            $request->validated('per_page', 12)
        );

        return $this->success(
            __('api.directors.movies'),
            [
                Keys::movies => MovieListResource::collection(
                    $movies->getCollection()
                ),
                Keys::pagination => new PaginationResource($movies),
            ]
        );
    }


}
