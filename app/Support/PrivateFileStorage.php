<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores sensitive uploads (payment proofs, identity documents) on the private "local" disk.
 * They have no public URL and are served to admins through an authenticated download route.
 */
class PrivateFileStorage
{
    public const DISK = 'local';

    /**
     * Store the file and attach it to the model, returning the stored path.
     */
    public static function attach(Model $model, UploadedFile $file, string $directory, string $collection, int $sortOrder = 0): string
    {
        $path = $file->store($directory, self::DISK);

        $model->attachments()->create([
            'collection' => $collection,
            'disk' => self::DISK,
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
            'sort_order' => $sortOrder,
        ]);

        return $path;
    }

    /**
     * @param  array<int, string>  $paths
     */
    public static function delete(array $paths): void
    {
        Storage::disk(self::DISK)->delete($paths);
    }
}
