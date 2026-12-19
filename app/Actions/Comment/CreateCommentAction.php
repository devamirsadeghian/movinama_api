<?php

namespace App\Actions\Comment;

use App\Enums\CommentStatus;
use App\Models\Comment;
use App\Models\Movie;
use App\Models\User;

class CreateCommentAction
{
    public function execute(
        User $user,
        int $movieId,
        string $body
    ): Comment {
        $movie = Movie::query()
            ->published()
            ->findOrFail($movieId);

        return $movie->comments()->create([
            'user_id' => $user->id,
            'body' => $body,
            'status' => CommentStatus::draft->value,
            'parent_id' => null,
        ]);
    }
}
