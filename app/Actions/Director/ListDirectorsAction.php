<?php

namespace App\Actions\Director;

use App\Models\Director;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListDirectorsAction
{
    public function execute(
        ?string $search = null,
        int $perPage = 12
    ): LengthAwarePaginator {
        return Director::query()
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
