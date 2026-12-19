<?php

namespace App\Actions\Slider;

use App\Models\Slider;
use Illuminate\Database\Eloquent\Collection;

class ListActiveSlidersAction
{
    public function execute(): Collection
    {
        $now = now();

        return Slider::query()
            ->where('is_active', true)
            ->where(function ($query) use ($now) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            })
            ->with([
                'movie' => function ($query) {
                    $query->published();
                },
            ])
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }
}
