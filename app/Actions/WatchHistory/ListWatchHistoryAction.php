<?php

namespace App\Actions\WatchHistory;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListWatchHistoryAction
{
    public function execute(
        User $user,
        int $perPage = 12
    ): LengthAwarePaginator {
        return $user->watchHistories()
            ->with([
                'movie' => function ($query) {
                    $query->published();
                },
            ])
            ->whereHas('movie', function ($query) {
                $query->published();
            })
            ->latest('last_watched_at')
            ->paginate($perPage);
    }
}
