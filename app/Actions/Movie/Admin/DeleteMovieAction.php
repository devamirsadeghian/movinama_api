<?php

namespace App\Actions\Movie\Admin;

use App\Models\Movie;

class DeleteMovieAction
{
    public function execute(int $id): void
    {
        $movie = Movie::query()->findOrFail($id);

        $movie->delete();
    }
}
