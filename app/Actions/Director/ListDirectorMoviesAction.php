<?php

namespace App\Actions\Director;

use App\Models\Director;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListDirectorMoviesAction
{
    public function execute(
        int $id,
        int $perPage = 12
    ): LengthAwarePaginator {
        $director = Director::query()
            ->findOrFail($id);

        return $director->movies()
            ->published()
            ->latest()
            ->paginate($perPage);
    }
}
