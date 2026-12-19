<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Comment\CreateCommentAction;
use App\Actions\Comment\DeleteCommentAction;
use App\Actions\Comment\ListMovieCommentsAction;
use App\Http\Requests\Comment\CreateCommentRequest;
use App\Http\Requests\Comment\ListMovieCommentsRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\PaginationResource;
use App\Support\Keys;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class CommentController
{
    use ApiResponse;

    public function index(
        ListMovieCommentsRequest $request,
        int $movieId,
        ListMovieCommentsAction $action
    ) {
        $comments = $action->execute(
            $movieId,
            $request->validated('per_page', 12)
        );

        return $this->success(
            __('api.comments.list'),
            [
                Keys::comments => CommentResource::collection(
                    $comments->getCollection()
                ),
                Keys::pagination => new PaginationResource($comments),
            ]
        );
    }

    public function store(
        CreateCommentRequest $request,
        int $movieId,
        CreateCommentAction $action
    ) {
        $comment = $action->execute(
            $request->user(),
            $movieId,
            $request->validated('body')
        );

        return $this->success(
            __('api.comments.created'),
            [
                'comment' => new CommentResource($comment),
            ],
            201
        );
    }

    public function destroy(
        Request $request,
        int $commentId,
        DeleteCommentAction $action
    ) {
        $action->execute(
            $request->user(),
            $commentId
        );

        return $this->success(
            __('api.comments.deleted')
        );
    }
}
