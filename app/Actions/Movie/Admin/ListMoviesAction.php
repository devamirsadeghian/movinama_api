<?php

namespace App\Actions\Movie\Admin;

use App\Models\Movie;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListMoviesAction
{
    public function execute(
        ?string $search = null,
        ?string $status = null,
        int $perPage = 12
    ): LengthAwarePaginator {
        return Movie::query()
            ->with(['director', 'genres', 'actors'])
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title_fa', 'like', "%{$search}%")
                        ->orWhere('title_en', 'like', "%{$search}%");
                });
            })
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate($perPage);
    }
}
