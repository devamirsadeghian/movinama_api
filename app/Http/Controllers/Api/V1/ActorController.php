<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Actor\ListActorsAction;
use App\Http\Requests\ListActorsRequest;
use App\Http\Resources\ActorResource;
use App\Actions\Actor\ListActorMoviesAction;
use App\Http\Requests\ListDirectorMoviesRequest;
use App\Actions\Actor\GetActorDetailsAction;
use App\Http\Resources\MovieListResource;
use App\Http\Resources\PaginationResource;
use App\Support\Keys;
use App\Traits\ApiResponse;

class ActorController
{
    use ApiResponse;

    public function index(
        ListActorsRequest $request,
        ListActorsAction $action
    ) {
        $actors = $action->execute(
            $request->validated('search'),
            $request->validated('per_page', 12)
        );

        return $this->success(
            __('api.actors.list'),
            [
                Keys::actors => ActorResource::collection(
                    $actors->getCollection()
                ),
                Keys::pagination => new PaginationResource($actors),
            ]
        );
    }



    public function movies(
        ListDirectorMoviesRequest $request,
        int $id,
        ListActorMoviesAction $action
    ) {
        $movies = $action->execute(
            $id,
            $request->validated('per_page', 12)
        );

        return $this->success(
            __('api.actors.movies'),
            [
                Keys::movies => MovieListResource::collection(
                    $movies->getCollection()
                ),
                Keys::pagination => new PaginationResource($movies),
            ]
        );
    }



    public function show(
        int $id,
        GetActorDetailsAction $action
    ) {
        $actor = $action->execute($id);

        return $this->success(
            __('api.actors.details'),
            [
                'actor' => new ActorResource($actor),
            ]
        );
    }
}
