<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\WatchHistory\UpdateWatchProgressAction;
use App\Actions\WatchHistory\ListWatchHistoryAction;
use App\Actions\WatchHistory\DeleteWatchHistoryAction;
use App\Http\Requests\WatchHistory\UpdateWatchProgressRequest;
use App\Http\Requests\WatchHistory\ListWatchHistoryRequest;
use App\Http\Resources\WatchHistoryResource;
use App\Http\Resources\PaginationResource;
use App\Support\Keys;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class WatchHistoryController
{
    use ApiResponse;


    public function index(
        ListWatchHistoryRequest $request,
        ListWatchHistoryAction $action
    ) {
        $histories = $action->execute(
            $request->user(),
            $request->validated('per_page', 12)
        );

        return $this->success(
            __('api.watch_history.list'),
            [
                'watch_history' => WatchHistoryResource::collection(
                    $histories->getCollection()
                ),
                Keys::pagination => new PaginationResource($histories),
            ]
        );
    }




    public function update(
        UpdateWatchProgressRequest $request,
        int $movieId,
        UpdateWatchProgressAction $action
    ) {
        $history = $action->execute(
            $request->user(),
            $movieId,
            $request->validated('progress_seconds')
        );

        return $this->success(
            __('api.watch_history.updated'),
            [
                Keys::watch_history => new WatchHistoryResource($history),
            ]
        );
    }



    public function destroy(
        Request $request,
        int $movieId,
        DeleteWatchHistoryAction $action
    ) {
        $action->execute(
            $request->user(),
            $movieId
        );

        return $this->success(
            __('api.watch_history.deleted')
        );
    }
}
