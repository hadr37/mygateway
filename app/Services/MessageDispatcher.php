<?php

namespace App\Services;

use App\Jobs\SendMessageJob;
use App\Models\Broadcast;
use App\Models\Device;
use App\Models\Message;
use App\Models\Setting;
use App\Support\MessageTemplate;
use App\Support\Phone;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class MessageDispatcher
{
    /**
     * Parse a Fonnte-style target string: "0812xxx|Budi|var1|var2,0813yyy".
     *
     * @return list<array{target: string, name: ?string, vars: list<string>, raw: string}>
     */
    public static function parseTargets(string $targets, ?string $countryCode = null): array
    {
        $parsed = [];
        foreach (preg_split('/[,\n]+/', $targets) as $item) {
            $parts = array_map('trim', explode('|', $item));
            $raw = $parts[0] ?? '';
            if ($raw === '') {
                continue;
            }
            $parsed[] = [
                'target' => Phone::normalize($raw, $countryCode),
                'name' => ($parts[1] ?? '') !== '' ? $parts[1] : null,
                'vars' => array_slice($parts, 2),
                'raw' => $raw,
            ];
        }

        return $parsed;
    }

    /** Rentang yang boleh dipilih superadmin untuk jeda acak (detik). */
    public const LIMIT_MIN = 1;

    public const LIMIT_MAX = 300;

    /** Jeda acak bawaan bila superadmin belum mengaturnya. */
    public const DEFAULT_DELAY = [5, 10];

    /**
     * Jeda acak yang berlaku, diatur superadmin di Admin → Pengaturan.
     * Jeda selalu aktif dan pengirim tidak bisa keluar dari rentang ini.
     *
     * @return array{0: int, 1: int}
     */
    public static function delayBounds(): array
    {
        $min = (int) Setting::get('delay_min', self::DEFAULT_DELAY[0]);
        $max = (int) Setting::get('delay_max', self::DEFAULT_DELAY[1]);
        $min = max(self::LIMIT_MIN, min(self::LIMIT_MAX, $min));
        $max = max($min, min(self::LIMIT_MAX, $max));

        return [$min, $max];
    }

    /**
     * "5" => [5, 5], "3-10" => [3, 10], kosong => rentang superadmin.
     * Nilai di luar rentang superadmin dipaskan ke batasnya.
     *
     * @param  array{0: int, 1: int}|null  $bounds
     * @return array{0: int, 1: int}
     */
    public static function parseDelay(?string $delay, ?array $bounds = null): array
    {
        $bounds ??= self::delayBounds();
        $delay = trim((string) $delay);
        if ($delay === '') {
            return $bounds;
        }
        if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $delay, $m)) {
            return self::clampDelay([(int) $m[1], (int) $m[2]], $bounds);
        }

        return self::clampDelay([(int) $delay, (int) $delay], $bounds);
    }

    /**
     * @param  array{0: int, 1: int}  $delay
     * @param  array{0: int, 1: int}|null  $bounds
     * @return array{0: int, 1: int}
     */
    public static function clampDelay(array $delay, ?array $bounds = null): array
    {
        [$lo, $hi] = $bounds ?? self::delayBounds();
        [$a, $b] = array_map(
            fn (int $s): int => max($lo, min($hi, $s)),
            [(int) $delay[0], (int) $delay[1]],
        );

        return [min($a, $b), max($a, $b)];
    }

    /**
     * Queue one message per recipient. The first goes at $startAt (or now),
     * each next one a random delay_min..delay_max seconds after the previous.
     *
     * @param  list<array{target: ?string, name: ?string, vars: list<string>}>  $recipients
     * @return list<Message>
     */
    public function queue(
        Device $device,
        array $recipients,
        ?string $message,
        ?string $mediaPath = null,
        ?string $filename = null,
        ?Carbon $startAt = null,
        ?array $delay = null,
        string $source = 'api',
        ?Broadcast $broadcast = null,
    ): array {
        $recipients = array_values(array_filter($recipients, fn ($r) => ! empty($r['target'])));
        if ($recipients === []) {
            throw new InvalidArgumentException('no valid target');
        }
        if (trim((string) $message) === '' && ! $mediaPath) {
            throw new InvalidArgumentException('message or file is required');
        }

        $user = $device->user;
        if ($reason = $user->sendBlockReason(count($recipients))) {
            throw new InvalidArgumentException($reason);
        }

        [$min, $max] = $delay === null ? self::delayBounds() : self::clampDelay($delay);
        $at = ($startAt && $startAt->isFuture()) ? $startAt->copy() : now();
        $queued = [];

        foreach ($recipients as $i => $recipient) {
            if ($i > 0) {
                $at = $at->copy()->addSeconds(random_int($min, $max));
            }

            $queued[] = $msg = Message::create([
                'user_id' => $user->id,
                'device_id' => $device->id,
                'broadcast_id' => $broadcast?->id,
                'direction' => 'out',
                'source' => $source,
                'target' => $recipient['target'],
                'name' => $recipient['name'] ?? null,
                'message' => MessageTemplate::render($message, $recipient['name'] ?? null, $recipient['vars'] ?? []),
                'media_path' => $mediaPath,
                'filename' => $filename,
                'status' => 'pending',
                'scheduled_at' => $at,
            ]);

            $job = SendMessageJob::dispatch($msg->id);
            if ($at->isFuture()) {
                $job->delay($at);
            }
        }

        return $queued;
    }
}
