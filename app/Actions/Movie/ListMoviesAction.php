<?php

namespace App\Actions\Movie;

use App\Enums\MovieStatus;
use App\Models\Movie;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListMoviesAction
{
    public function execute(array $filters = []): LengthAwarePaginator
    {
        return Movie::query()
            ->published()

            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title_fa', 'LIKE', "%{$search}%")
                        ->orWhere('title_en', 'LIKE', "%{$search}%");
                });
            })

            ->when($filters['genre'] ?? null, function ($query, $genre) {
                $query->whereHas('genres', function ($q) use ($genre) {
                    $q->where('genres.slug', $genre)
                        ->where('genres.is_active', true);
                });
            })

            ->when($filters['year'] ?? null, function ($query, $year) {
                $query->where('release_year', $year);
            })

            ->latest()
            ->paginate($filters['per_page'] ?? 12);
    }
}
