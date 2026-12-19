<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MediaStorageService
{
    /**
     * ذخیره فایل در دیسک موردنظر
     */
    public function store(
        UploadedFile $file,
        string $directory,
        string $disk = 'public'
    ): string {
        $path = $file->store($directory, $disk);

        if (! is_string($path)) {
            throw new RuntimeException('ذخیره فایل با شکست مواجه شد.');
        }

        return $path;
    }

    /**
     * حذف فایل از دیسک
     */
    public function delete(
        ?string $path,
        string $disk = 'public'
    ): void {
        if ($path === null || $path === '') {
            return;
        }

        Storage::disk($disk)->delete($path);
    }

    /**
     * دریافت URL فایل عمومی
     */
    public function url(?string $path, string $disk = 'public'): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Storage::disk($disk)->url($path);
    }
}
