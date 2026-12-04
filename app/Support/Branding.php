<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Logo uploaded by the admin in Pengaturan, shown in the sidebar, auth pages,
 * landing page and as favicon. Kept on the public disk so browsers can load it.
 */
class Branding
{
    public const DISK = 'public';

    public const LOGO_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    public const LOGO_MAX_KILOBYTES = 5 * 1024;

    public static function logoPath(): ?string
    {
        return Setting::get('logo_path') ?: null;
    }

    /** Public URL of the logo, relative to the current host, or null for the default logo. */
    public static function logoUrl(): ?string
    {
        $path = self::logoPath();

        return $path ? asset('storage/'.$path) : null;
    }

    public static function replaceLogo(UploadedFile $file): void
    {
        $old = self::logoPath();
        Setting::put(['logo_path' => $file->store('branding', self::DISK)]);

        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }
    }

    public static function removeLogo(): void
    {
        if ($old = self::logoPath()) {
            Storage::disk(self::DISK)->delete($old);
        }
        Setting::put(['logo_path' => null]);
    }
}
