<?php

namespace App\Actions\Actor;

use App\Models\Actor;

class GetActorDetailsAction
{
    public function execute(int $id): Actor
    {
        return Actor::query()
            ->withCount([
                'movies as movies_count' => function ($query) {
                    $query->published();
                }
            ])
            ->findOrFail($id);
    }
}

