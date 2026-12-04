<?php

namespace App\Services;

use App\Models\Device;
use App\Support\MediaFile;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Thin client for the GOWA engine (go-whatsapp-web-multidevice) that runs
 * next to this app. Every call carries the gateway's basic-auth credentials.
 */
class Gowa
{
    private function http(?Device $device = null): PendingRequest
    {
        $request = Http::baseUrl(config('gowa.base_url'))
            ->withBasicAuth(config('gowa.username'), config('gowa.password'))
            ->timeout(config('gowa.timeout'))
            ->acceptJson();

        return $device ? $request->withHeaders(['X-Device-Id' => $device->gowa_id]) : $request;
    }

    /** @return array<string, mixed> the "results" field of a successful GOWA response */
    private function results(Response $response): array
    {
        $body = $response->json() ?? [];
        if ($response->failed()) {
            throw new RuntimeException($body['message'] ?? ('GOWA error HTTP '.$response->status()));
        }

        return is_array($body['results'] ?? null) ? $body['results'] : [];
    }

    public function webhookUrlFor(Device $device): string
    {
        return config('gowa.callback_url').'/api/gowa/webhook/'.$device->gowa_id;
    }

    public function createDevice(Device $device): void
    {
        $this->results($this->http()->post('/devices', [
            'device_id' => $device->gowa_id,
            'webhook_url' => $this->webhookUrlFor($device),
            'webhook_secret' => $device->gowa_secret,
            'webhook_events' => config('gowa.webhook_events'),
        ]));
    }

    /** Re-point the device's GOWA webhook at this app (e.g. after APP_URL changes). */
    public function syncWebhook(Device $device): void
    {
        $this->results($this->http()->patch('/devices/'.$device->gowa_id.'/webhook', [
            'webhook_url' => $this->webhookUrlFor($device),
            'webhook_secret' => $device->gowa_secret,
            'webhook_events' => config('gowa.webhook_events'),
        ]));
    }

    public function deleteDevice(Device $device): void
    {
        $response = $this->http()->delete('/devices/'.$device->gowa_id);
        if ($response->status() !== 404) {
            $this->results($response);
        }
    }

    /** @return array{qr: string, duration: int} QR as a data URI */
    public function loginQr(Device $device): array
    {
        $results = $this->results($this->http()->get('/devices/'.$device->gowa_id.'/login'));
        $link = (string) ($results['qr_link'] ?? '');
        if ($link === '') {
            throw new RuntimeException('GOWA did not return a QR code');
        }

        // The QR image is served by GOWA behind basic auth; fetch it here so
        // the browser never needs GOWA credentials. Only follow GOWA's own path.
        $path = parse_url($link, PHP_URL_PATH) ?: '';
        $image = $this->http()->accept('image/*')->get($path);
        if ($image->failed()) {
            throw new RuntimeException('Cannot load QR image from GOWA');
        }

        return [
            'qr' => 'data:image/png;base64,'.base64_encode($image->body()),
            'duration' => (int) ($results['qr_duration'] ?? 30),
        ];
    }

    public function loginCode(Device $device, string $phone): string
    {
        $results = $this->results($this->http()->post('/devices/'.$device->gowa_id.'/login/code?phone='.urlencode($phone)));

        return (string) ($results['pair_code'] ?? '');
    }

    public function logout(Device $device): void
    {
        $this->results($this->http()->post('/devices/'.$device->gowa_id.'/logout'));
    }

    public function reconnect(Device $device): void
    {
        $this->results($this->http()->post('/devices/'.$device->gowa_id.'/reconnect'));
    }

    /** @return array{connected: bool, logged_in: bool, phone: ?string} */
    public function status(Device $device): array
    {
        $status = $this->results($this->http()->get('/devices/'.$device->gowa_id.'/status'));
        $info = $this->results($this->http()->get('/devices/'.$device->gowa_id));
        $jid = (string) ($info['jid'] ?? '');

        return [
            'connected' => (bool) ($status['is_connected'] ?? false),
            'logged_in' => (bool) ($status['is_logged_in'] ?? false),
            'phone' => $jid !== '' ? strtok(strtok($jid, '@'), ':') : null,
        ];
    }

    /** Pull the live state from GOWA into the device row. */
    public function refresh(Device $device): Device
    {
        $state = $this->status($device);
        $connected = $state['connected'] && $state['logged_in'];
        $device->forceFill([
            'status' => $connected ? 'connected' : 'disconnected',
            'phone' => $state['phone'] ?: $device->phone,
            'connected_at' => $connected ? ($device->connected_at ?? now()) : null,
        ])->save();

        return $device;
    }

    /** @return string WhatsApp message id */
    public function sendText(Device $device, string $target, string $message): string
    {
        $results = $this->results($this->http($device)->post('/send/message', [
            'phone' => $target,
            'message' => $message,
        ]));

        return (string) ($results['message_id'] ?? '');
    }

    /**
     * Upload a stored media file to GOWA. GOWA only accepts JPEG/PNG as images and
     * MP4/MKV/AVI as videos, so every other type is sent as a document.
     */
    public function sendMedia(Device $device, string $target, string $mediaPath, ?string $caption = null, ?string $filename = null): string
    {
        $disk = Storage::disk(MediaFile::DISK);
        if (! $disk->exists($mediaPath)) {
            throw new RuntimeException('media file not found');
        }

        $mime = $disk->mimeType($mediaPath) ?: 'application/octet-stream';
        $field = match (true) {
            in_array($mime, ['image/jpeg', 'image/png'], true) => 'image',
            in_array($mime, ['video/mp4', 'video/x-matroska', 'video/x-msvideo'], true) => 'video',
            default => 'file',
        };

        $results = $this->results($this->http($device)
            ->attach($field, $disk->get($mediaPath), $filename ?: basename($mediaPath), ['Content-Type' => $mime])
            ->post('/send/'.$field, array_filter([
                'phone' => $target,
                'caption' => $caption,
            ], fn ($v) => $v !== null && $v !== '')));

        return (string) ($results['message_id'] ?? '');
    }

    public function isOnWhatsApp(Device $device, string $phone): bool
    {
        $results = $this->results($this->http($device)->get('/user/check', ['phone' => $phone]));

        return (bool) ($results['is_on_whatsapp'] ?? false);
    }

    /** @return list<array{id: string, name: string, participants: int}> */
    public function groups(Device $device): array
    {
        $results = $this->results($this->http($device)->get('/user/my/groups'));

        return collect($results['data'] ?? [])->map(fn (array $g) => [
            'id' => (string) ($g['JID'] ?? $g['jid'] ?? ''),
            'name' => (string) ($g['Name'] ?? $g['name'] ?? ''),
            'participants' => count($g['Participants'] ?? $g['participants'] ?? []),
        ])->values()->all();
    }
}
