<?php

namespace App\Actions\Profile;

use App\Models\User;
use App\Services\MediaStorageService;
use Illuminate\Http\UploadedFile;
use Throwable;

class UpdateProfileAction
{
    public function __construct(
        private MediaStorageService $mediaStorage
    ) {
    }

    public function execute(User $user, array $data): User
    {
        $oldPhoto = $user->photo;
        $newPhoto = null;

        $passwordChanged = isset($data['password']);

        unset(
            $data['current_password'],
            $data['password_confirmation']
        );

        try {
            if (
                isset($data['photo']) &&
                $data['photo'] instanceof UploadedFile
            ) {
                $newPhoto = $this->mediaStorage->store(
                    $data['photo'],
                    'users/photos',
                    'public'
                );

                $data['photo'] = $newPhoto;
            }

            $user->update($data);

            // پس از موفقیت ذخیره اطلاعات، عکس قبلی حذف می‌شود.
            if ($newPhoto && $oldPhoto) {
                $this->mediaStorage->delete($oldPhoto, 'public');
            }

            if ($passwordChanged) {
                $user->tokens()->delete();
            }

            return $user->refresh();

        } catch (Throwable $exception) {
            // در صورت شکست عملیات، فایل جدید پاک می‌شود.
            if ($newPhoto) {
                $this->mediaStorage->delete($newPhoto, 'public');
            }

            throw $exception;
        }
    }
}
