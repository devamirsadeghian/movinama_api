<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Movie\Admin\ListMoviesAction;
use App\Actions\Movie\Admin\CreateMovieAction;
use App\Actions\Movie\Admin\UpdateMovieAction;
use App\Actions\Movie\Admin\DeleteMovieAction;
use App\Http\Requests\Admin\StoreMovieRequest;
use App\Http\Requests\Admin\UpdateMovieRequest;
use App\Http\Resources\Admin\MovieAdminResource;
use App\Http\Resources\PaginationResource;
use App\Models\Movie;
use App\Support\Keys;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class AdminMovieController
{
    use ApiResponse;

    public function index(
        Request $request,
        ListMoviesAction $action
    ) {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', 'string', 'in:draft,published,archived'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:48'],
        ]);

        $movies = $action->execute(
            $validated['search'] ?? null,
            $validated['status'] ?? null,
            $validated['per_page'] ?? 12
        );

        return $this->success(
            __('api.admin.movies.list'),
            [
                Keys::movies => MovieAdminResource::collection(
                    $movies->getCollection()
                ),
                Keys::pagination => new PaginationResource($movies),
            ]
        );
    }

    public function store(
        StoreMovieRequest $request,
        CreateMovieAction $action
    ) {
        $movie = $action->execute($request->validated());

        return $this->success(
            __('api.admin.movies.created'),
            [
                'movie' => new MovieAdminResource($movie),
            ],
            201
        );
    }


    public function show(int $movie)
    {
        $movie = Movie::query()
            ->with(['director', 'genres', 'actors'])
            ->findOrFail($movie);

        return $this->success(
            __('api.admin.movies.details'),
            [
                'movie' => new MovieAdminResource($movie),
            ]
        );
    }



    public function update(
        UpdateMovieRequest $request,
        int $movie,
        UpdateMovieAction $action
    ) {
        $updatedMovie = $action->execute(
            $movie,
            $request->validated()
        );

        return $this->success(
            __('api.admin.movies.updated'),
            [
                'movie' => new MovieAdminResource($updatedMovie),
            ]
        );
    }

    public function destroy(
        int $movie,
        DeleteMovieAction $action
    ) {
        $action->execute($movie);

        return $this->success(
            __('api.admin.movies.deleted')
        );
    }
}
