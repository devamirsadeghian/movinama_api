<?php

namespace App\Actions\Movie\Admin;

use App\Models\Movie;
use App\Services\MediaStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class UpdateMovieAction
{
    public function __construct(
        private MediaStorageService $mediaStorage
    ) {
    }

    public function execute(int $id, array $data): Movie
    {
        $newFiles = [];
        $oldFiles = [];

        try {
            $movie = DB::transaction(function () use (
                $id,
                $data,
                &$newFiles,
                &$oldFiles
            ) {
                $movie = Movie::query()
                    ->lockForUpdate()
                    ->findOrFail($id);

                $genreIds = $data['genre_ids'] ?? null;
                $actorIds = $data['actor_ids'] ?? null;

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
                        $oldFiles[] = $movie->{$field};

                        $data[$field] = $path;
                    } else {
                        // نبودن فایل یا ارسال null، تصویر فعلی را حفظ می‌کند.
                        unset($data[$field]);
                    }
                }

                $movie->update($data);

                if ($genreIds !== null) {
                    $movie->genres()->sync($genreIds);
                }

                if ($actorIds !== null) {
                    $movie->actors()->sync($actorIds);
                }

                return $movie->refresh()->load([
                    'director',
                    'genres',
                    'actors',
                ]);
            });

        } catch (Throwable $exception) {

            // در صورت شکست تراکنش، فایل‌های جدید حذف می‌شوند.
            foreach ($newFiles as $path) {
                $this->mediaStorage->delete($path, 'public');
            }

            throw $exception;
        }

        // پس از موفقیت تراکنش، فایل‌های قدیمی حذف می‌شوند.
        foreach ($oldFiles as $path) {
            $this->mediaStorage->delete($path, 'public');
        }

        return $movie;
    }
}
