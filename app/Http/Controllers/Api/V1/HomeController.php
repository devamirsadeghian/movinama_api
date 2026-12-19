<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Home\GetHomeDataAction;
use App\Http\Resources\MovieListResource;
use App\Http\Resources\GenreResource;
use App\Support\Keys;
use App\Traits\ApiResponse;

class HomeController
{
    use ApiResponse;

    public function index(GetHomeDataAction $action)
    {
        $homeData = $action->execute();


        return $this->success(__('api.films.home'), [
            Keys::featured_movies => MovieListResource::collection($homeData['featured_movies']),
            Keys::latest_movies => MovieListResource::collection($homeData['latest_movies']),
            Keys::genres => GenreResource::collection($homeData['genres']),
        ], 200);

    }
}
