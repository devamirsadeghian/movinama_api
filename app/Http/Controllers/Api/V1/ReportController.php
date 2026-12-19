<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Report\CreateCommentReportAction;
use App\Actions\Report\CreateMovieReportAction;
//use App\Http\Controllers\Controller;
use App\Http\Requests\Report\CreateReportRequest;
use App\Http\Resources\ReportResource;
use App\Traits\ApiResponse;

class ReportController
{
    use ApiResponse;

    public function storeMovieReport(
        CreateReportRequest $request,
        int $movieId,
        CreateMovieReportAction $action
    ) {
        $report = $action->execute(
            $request->user(),
            $movieId,
            $request->validated()
        );

        return $this->success(
            __('api.reports.created'),
            [
                'report' => new ReportResource($report),
            ],
            201
        );
    }

    public function storeCommentReport(
        CreateReportRequest $request,
        int $commentId,
        CreateCommentReportAction $action
    ) {
        $report = $action->execute(
            $request->user(),
            $commentId,
            $request->validated()
        );

        return $this->success(
            __('api.reports.created'),
            [
                'report' => new ReportResource($report),
            ],
            201
        );
    }
}
