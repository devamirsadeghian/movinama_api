<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Movie\GetMovieDetailsAction;
use App\Actions\Movie\ListMoviesAction;
use App\Http\Requests\ListMoviesRequest;
use App\Http\Resources\MovieListResource;
use App\Http\Resources\MovieResource;

class MovieController
{

    public function index(
        ListMoviesRequest $request,
        ListMoviesAction $action
    ) {
        // لاراول به کمک Dependency Injection خودش نمونه این کلاس را ایجاد می‌کند و به متد کنترلر می‌دهد. بنابراین نیازی نیست دستی بنویسیم
        // $action = new ListMoviesAction();
        $movies = $action->execute($request->validated());

        return MovieListResource::collection($movies);
    }


    public function show(
        string $slug,
        GetMovieDetailsAction $action
    ) {
        $movie = $action->execute($slug);

        return new MovieResource($movie);
    }
}
