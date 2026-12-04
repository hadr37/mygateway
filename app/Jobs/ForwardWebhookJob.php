<?php

namespace App\Jobs;

use App\Models\Device;
use App\Support\SafeUrl;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Deliver an event to the webhook URL a user configured on their device. */
class ForwardWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(public int $deviceId, public array $payload) {}

    public function handle(): void
    {
        $device = Device::find($this->deviceId);
        if (! $device || ! SafeUrl::allowed($device->webhook_url)) {
            return;
        }

        $body = json_encode($this->payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $response = Http::timeout(15)
            ->withoutRedirecting()
            ->withHeaders([
                // Receivers verify this HMAC with their device token.
                'X-Gateway-Signature' => 'sha256='.hash_hmac('sha256', $body, $device->token),
            ])
            ->withBody($body, 'application/json')
            ->post($device->webhook_url);

        if ($response->serverError()) {
            throw new RuntimeException('webhook receiver returned '.$response->status());
        }
    }
}
