<?php

namespace App\Actions\Watchlist;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListWatchlistAction
{
    public function execute(
        User $user,
        int $perPage = 12
    ): LengthAwarePaginator {
        return $user->watchlist()
            ->published()
            ->latest('watchlists.created_at')
            ->paginate($perPage);
    }
}
