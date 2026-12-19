<?php

namespace App\Actions\Comment;

use App\Enums\CommentStatus;
use App\Models\Movie;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListMovieCommentsAction
{
    public function execute(
        int $movieId,
        int $perPage = 12
    ): LengthAwarePaginator {
        $movie = Movie::query()
            ->published()
            ->findOrFail($movieId);

        return $movie->comments()
            ->whereNull('parent_id')
            ->where('status', CommentStatus::accept->value)
            ->with([
                'user:id,name,username',
                'replies' => function ($query) {
                    $query->where(
                        'status',
                        CommentStatus::accept->value
                    )
                        ->with('user:id,name,username')
                        ->oldest();
                },
            ])
            ->latest()
            ->paginate($perPage);
    }
}
