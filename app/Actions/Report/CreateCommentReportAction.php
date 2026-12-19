<?php

namespace App\Actions\Report;

use App\Enums\CommentStatus;
use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\Report;
use App\Models\User;

class CreateCommentReportAction
{
    public function execute(
        User $user,
        int $commentId,
        array $data
    ): Report {
        $comment = Comment::query()
            ->where('status', CommentStatus::accept->value)
            ->whereHas('movie', function ($query) {
                $query->published();
            })
            ->findOrFail($commentId);

        return $comment->reports()->create([
            'user_id' => $user->id,
            'reason' => $data['reason'],
            'description' => $data['description'] ?? null,
            'status' => ReportStatus::pending->value,
        ]);
    }
}
