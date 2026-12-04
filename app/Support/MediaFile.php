<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;

/**
 * Media attachments (images, video, documents) are uploaded files kept on the
 * private local disk and sent to GOWA as multipart uploads, never as URLs.
 */
class MediaFile
{
    public const DISK = 'local';

    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', '3gp', 'mov', 'mp3', 'ogg', 'm4a', 'pdf', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar'];

    public const MAX_KILOBYTES = 20 * 1024;

    /**
     * Validation rules for an optional media upload.
     *
     * @return list<mixed>
     */
    public static function rules(): array
    {
        return ['nullable', File::types(self::EXTENSIONS)->max(self::MAX_KILOBYTES)];
    }

    /** Value for an <input type="file" accept="…"> that lists the allowed extensions. */
    public static function acceptAttribute(): string
    {
        return '.'.implode(',.', self::EXTENSIONS);
    }

    /**
     * Store an upload for a user.
     *
     * @return array{media_path: string, filename: string}
     */
    public static function store(UploadedFile $file, int $userId): array
    {
        return [
            'media_path' => $file->store('media/'.$userId, self::DISK),
            'filename' => mb_substr($file->getClientOriginalName(), 0, 255),
        ];
    }

    /** Remove a stored file that ended up unused, e.g. when queueing failed. */
    public static function delete(?string $mediaPath): void
    {
        if ($mediaPath) {
            Storage::disk(self::DISK)->delete($mediaPath);
        }
    }
}
