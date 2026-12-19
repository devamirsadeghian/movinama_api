<?php

namespace App\Actions\Report;

use App\Enums\ReportStatus;
use App\Models\Movie;
use App\Models\Report;
use App\Models\User;

class CreateMovieReportAction
{
    public function execute(
        User $user,
        int $movieId,
        array $data
    ): Report {
        $movie = Movie::query()
            ->published()
            ->findOrFail($movieId);

        return $movie->reports()->create([
            'user_id' => $user->id,
            'reason' => $data['reason'],
            'description' => $data['description'] ?? null,
            'status' => ReportStatus::pending->value,
        ]);
    }
}
