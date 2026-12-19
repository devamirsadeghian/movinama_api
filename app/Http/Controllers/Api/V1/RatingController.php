<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Rating\RateMovieAction;
use App\Actions\Rating\DeleteMovieRatingAction;
use App\Actions\Rating\ListMovieRatingsAction;
use App\Http\Requests\RateMovieRequest;
use App\Http\Requests\ListMovieRatingsRequest;
use App\Http\Resources\RatingResource;
use App\Http\Resources\PaginationResource;
use App\Models\User;
use App\Support\Keys;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class RatingController
{
    use ApiResponse;

    public function index(
        ListMovieRatingsRequest $request,
        int $movieId,
        ListMovieRatingsAction $action
    ) {
        $result = $action->execute(
            $movieId,
            $request->validated('per_page', 12)
        );

        $ratings = $result['ratings'];

        return $this->success(
            __('api.ratings.list'),
            [
                'average_rating' => $result['average_rating'],
                'ratings_count' => $result['ratings_count'],
                'ratings' => RatingResource::collection(
                    $ratings->getCollection()
                ),
                Keys::pagination => new PaginationResource($ratings),
            ]
        );
    }


    public function store(
        RateMovieRequest $request,
        int $movieId,
        RateMovieAction $action
    ) {
        $rating = $action->execute(
            $request->user(),
            $movieId,
            $request->validated('rating')
        );

        return $this->success(
            __('api.ratings.saved'),
            [
                'rating' => new RatingResource($rating),
            ]
        );
    }

    public function destroy(
        Request $request,
        int $movieId,
        DeleteMovieRatingAction $action
    ) {
        $action->execute(
            $request->user(),
            $movieId
        );

        return $this->success(
            __('api.ratings.deleted')
        );
    }
}
// 3|B94HdphB51jJurlfXyWXKFUabUrvyWAsCE0cOQqW9769a4af
