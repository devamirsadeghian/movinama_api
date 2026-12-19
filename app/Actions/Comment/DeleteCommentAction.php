<?php

namespace App\Actions\Comment;

use App\Models\Comment;
use App\Models\User;

class DeleteCommentAction
{
    public function execute(
        User $user,
        int $commentId
    ): void {
        $comment = Comment::query()
            ->where('user_id', $user->id)
            ->findOrFail($commentId);

        $comment->delete();
    }
}
