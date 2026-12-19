<?php

namespace App\Actions\Actor;

use App\Models\Actor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListActorMoviesAction
{
    public function execute(
        int $id,
        int $perPage = 12
    ): LengthAwarePaginator {
        $actor = Actor::query()->findOrFail($id);

        return $actor->movies()
            ->published()
            ->latest()
            ->paginate($perPage);
    }
}
