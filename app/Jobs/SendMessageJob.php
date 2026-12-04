<?php

namespace App\Jobs;

use App\Models\Message;
use App\Services\Gowa;
use App\Support\Watermark;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendMessageJob implements ShouldQueue
{
    use Queueable;

    /** A retry could deliver the same WhatsApp message twice, so never retry. */
    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public int $messageId) {}

    public function handle(Gowa $gowa): void
    {
        // Claim the row so a duplicate job cannot send it again.
        $claimed = Message::whereKey($this->messageId)->where('status', 'pending')->update(['status' => 'processing']);
        if (! $claimed) {
            return;
        }

        $message = Message::with(['device.user', 'broadcast'])->find($this->messageId);
        $device = $message?->device;
        if (! $device) {
            return;
        }
        $user = $device->user;

        if ($reason = $user->sendBlockReason()) {
            $this->markFailed($message, $reason);

            return;
        }
        if (! $user->consumeQuota()) {
            $this->markFailed($message, 'quota not enough');

            return;
        }

        // The stored message stays as written; only what goes to WhatsApp carries the watermark.
        $text = Watermark::apply($message->message, $user);

        try {
            $waId = $message->media_path
                ? $gowa->sendMedia($device, $message->target, $message->media_path, $text, $message->filename)
                : $gowa->sendText($device, $message->target, (string) $text);

            $message->forceFill([
                'status' => 'sent',
                'wa_message_id' => $waId ?: null,
                'sent_at' => now(),
                'error' => null,
            ])->save();
        } catch (Throwable $e) {
            $user->refundQuota();
            $this->markFailed($message, $e->getMessage());
        }

        $message->broadcast?->refreshProgress();
    }

    private function markFailed(Message $message, string $reason): void
    {
        $message->forceFill(['status' => 'failed', 'error' => mb_substr($reason, 0, 1000)])->save();
        $message->broadcast?->refreshProgress();
    }
}
