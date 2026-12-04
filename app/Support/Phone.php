<?php

namespace App\Support;

class Phone
{
    /**
     * Normalize a Fonnte-style target into what GOWA accepts:
     * digits with country code for people, the full JID for groups.
     * Returns null when the target is not usable.
     */
    public static function normalize(string $raw, ?string $countryCode = null): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        if (str_ends_with($raw, '@g.us')) {
            return preg_match('/^[0-9-]+@g\.us$/', $raw) ? $raw : null;
        }

        $raw = preg_replace('/@s\.whatsapp\.net$/', '', $raw);
        $digits = preg_replace('/\D+/', '', $raw);
        $countryCode = $countryCode ?? config('gowa.default_country_code');

        if ($countryCode !== '0' && $countryCode !== '' && str_starts_with($digits, '0')) {
            $digits = $countryCode.substr($digits, 1);
        }

        $length = strlen($digits);

        return ($length >= 8 && $length <= 15) ? $digits : null;
    }

    public static function isGroup(string $target): bool
    {
        return str_ends_with($target, '@g.us');
    }
}
