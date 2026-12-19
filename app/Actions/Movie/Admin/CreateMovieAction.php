<?php

namespace App\Actions\Movie\Admin;

use App\Models\Movie;
use App\Services\MediaStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class CreateMovieAction
{
    public function __construct(
        private MediaStorageService $mediaStorage
    ) {
    }

    public function execute(array $data): Movie
    {
        $newFiles = [];

        try {
            return DB::transaction(function () use ($data, &$newFiles) {
                $genreIds = $data['genre_ids'] ?? [];
                $actorIds = $data['actor_ids'] ?? [];

                unset($data['genre_ids'], $data['actor_ids']);

                foreach (['poster', 'backdrop'] as $field) {
                    if (
                        isset($data[$field]) &&
                        $data[$field] instanceof UploadedFile
                    ) {
                        $directory = $field === 'poster'
                            ? 'movies/posters'
                            : 'movies/backdrops';

                        $path = $this->mediaStorage->store(
                            $data[$field],
                            $directory,
                            'public'
                        );

                        $newFiles[] = $path;
                        $data[$field] = $path;
                    } else {
                        unset($data[$field]);
                    }
                }

                $movie = Movie::query()->create($data);

                if (!empty($genreIds)) {
                    $movie->genres()->sync($genreIds);
                }

                if (!empty($actorIds)) {
                    $movie->actors()->sync($actorIds);
                }

                return $movie->refresh()->load([
                    'director',
                    'genres',
                    'actors',
                ]);
            });
        } catch (Throwable $exception) {
            foreach ($newFiles as $path) {
                $this->mediaStorage->delete($path, 'public');
            }

            throw $exception;
        }
    }
}
