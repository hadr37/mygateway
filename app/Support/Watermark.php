<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;

/**
 * Footer added to every outgoing message of a non-admin sender, e.g.
 * "_Dikirim via MyGateway_" plus a link that WhatsApp makes clickable.
 * Admins set the text and link in Pengaturan.
 */
class Watermark
{
    public const DEFAULT_TEXT = 'Dikirim via MyGateway';

    public static function enabled(): bool
    {
        return (bool) Setting::get('watermark_enabled', '1');
    }

    public static function text(): string
    {
        return (string) Setting::get('watermark_text', self::DEFAULT_TEXT);
    }

    public static function url(): ?string
    {
        return Setting::get('watermark_url') ?: null;
    }

    /** The footer itself, or null when there is nothing to add. */
    public static function footer(): ?string
    {
        if (! self::enabled()) {
            return null;
        }

        $lines = array_filter([
            trim(self::text()) !== '' ? '_'.trim(self::text()).'_' : null,
            self::url(),
        ]);

        // One compact line; WhatsApp has no right alignment to pin it to a corner.
        return $lines === [] ? null : implode(' · ', $lines);
    }

    /** Append the footer to a message or caption sent by $sender. */
    public static function apply(?string $message, User $sender): ?string
    {
        $footer = $sender->isAdmin() ? null : self::footer();
        if ($footer === null) {
            return $message;
        }

        return trim((string) $message) === '' ? $footer : rtrim($message)."\n\n".$footer;
    }
}
