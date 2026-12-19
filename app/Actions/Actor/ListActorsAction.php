<?php

namespace App\Actions\Actor;

use App\Models\Actor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListActorsAction
{
    public function execute(
        ?string $search = null,
        int $perPage = 12
    ): LengthAwarePaginator {
        return Actor::query()
            ->withCount([
                'movies as movies_count' => function ($query) {
                    $query->published();
                }
            ])
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate($perPage);
    }
}
