<?php

namespace App\Http\Controllers;

use App\Jobs\ForwardWebhookJob;
use App\Models\Autoreply;
use App\Models\Device;
use App\Models\Message;
use App\Services\MessageDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Receives events from the GOWA engine. Each device has its own URL and
 * HMAC secret, so the device is known from the route and verified by signature.
 */
class GowaWebhookController extends Controller
{
    public function __invoke(Request $request, string $gowaId, MessageDispatcher $dispatcher): JsonResponse
    {
        $device = Device::with('user')->where('gowa_id', $gowaId)->first();
        if (! $device) {
            return response()->json(['status' => false], 404);
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $device->gowa_secret);
        if (! hash_equals($expected, (string) $request->header('X-Hub-Signature-256'))) {
            return response()->json(['status' => false, 'reason' => 'invalid signature'], 401);
        }

        $event = (string) $request->input('event');
        $payload = (array) $request->input('payload', []);

        match ($event) {
            'message' => $this->onMessage($device, $payload, $dispatcher),
            'message.ack' => $this->onAck($device, $payload),
            'device.logged_out', 'device.temporary_ban' => $device->forceFill(['status' => 'disconnected', 'connected_at' => null])->save(),
            default => null,
        };

        return response()->json(['status' => true]);
    }

    private function onMessage(Device $device, array $p, MessageDispatcher $dispatcher): void
    {
        if (! empty($p['is_from_me'])) {
            return;
        }

        $chatId = (string) ($p['chat_id'] ?? '');
        $isGroup = str_ends_with($chatId, '@g.us');
        $fromPhone = $this->jidUser((string) ($p['from'] ?? ''));
        // Fall back to the raw chat JID (e.g. an @lid chat) so replies still reach it.
        $sender = $isGroup ? $chatId : ($fromPhone ?: ($this->jidUser($chatId) ?: $chatId));
        $text = (string) ($p['body'] ?? '');
        $name = $p['from_name'] ?? $p['sender_display_name'] ?? null;

        if (! $device->isConnected()) {
            $device->forceFill(['status' => 'connected', 'connected_at' => now()])->save();
        }

        Message::create([
            'user_id' => $device->user_id,
            'device_id' => $device->id,
            'direction' => 'in',
            'source' => 'whatsapp',
            'target' => $sender,
            'name' => $name,
            'message' => $text,
            'status' => 'received',
            'wa_message_id' => $p['id'] ?? null,
            'meta' => array_filter(['member' => $isGroup ? $fromPhone : null, 'is_group' => $isGroup]),
        ]);

        if ($device->webhook_url && (! $isGroup || $device->forward_group_messages)) {
            ForwardWebhookJob::dispatch($device->id, [
                'event' => 'message',
                'device' => $device->phone,
                'sender' => $sender,
                'member' => $isGroup ? $fromPhone : null,
                'name' => $name,
                'message' => $text,
                'is_group' => $isGroup,
                'id' => $p['id'] ?? null,
                'quoted' => $p['quoted_body'] ?? null,
                'timestamp' => $p['timestamp'] ?? now()->toIso8601String(),
                'raw' => $p,
            ]);
        }

        $this->autoreply($device, $sender, $isGroup, $text, $dispatcher, $isGroup ? null : $name);
    }

    private function autoreply(Device $device, string $sender, bool $isGroup, string $text, MessageDispatcher $dispatcher, ?string $name = null): void
    {
        if (! $device->autoreply_enabled || $sender === '' || trim($text) === '') {
            return;
        }

        $rule = Autoreply::where('user_id', $device->user_id)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('device_id')->orWhere('device_id', $device->id))
            ->orderByRaw("case when match_type = 'any' then 1 else 0 end")
            ->orderBy('id')
            ->get()
            ->first(fn (Autoreply $r) => (! $isGroup || ! $r->only_private) && $r->matches($text));

        if (! $rule) {
            return;
        }

        try {
            $dispatcher->queue($device, [['target' => $sender, 'name' => $name, 'vars' => []]], $rule->reply, $rule->media_path, $rule->filename, source: 'autoreply');
            $rule->increment('hits');
        } catch (InvalidArgumentException) {
            // Out of quota or expired package: stay silent rather than error the webhook.
        }
    }

    private function onAck(Device $device, array $p): void
    {
        $ids = array_filter((array) ($p['ids'] ?? []));
        $type = (string) ($p['receipt_type'] ?? '');
        if ($ids === []) {
            return;
        }

        $query = Message::where('device_id', $device->id)->where('direction', 'out')->whereIn('wa_message_id', $ids);

        if (in_array($type, ['read', 'read-self', 'played', 'played-self'], true)) {
            $query->update(['status' => 'read', 'read_at' => now()]);
            $status = 'read';
        } elseif ($type === 'delivered' || $type === '') {
            $query->where('status', 'sent')->update(['status' => 'delivered', 'delivered_at' => now()]);
            $status = 'delivered';
        } else {
            return;
        }

        if ($device->webhook_url) {
            $messages = Message::where('device_id', $device->id)->whereIn('wa_message_id', $ids)->get(['id', 'wa_message_id', 'target']);
            foreach ($messages as $m) {
                ForwardWebhookJob::dispatch($device->id, [
                    'event' => 'status',
                    'device' => $device->phone,
                    'id' => $m->id,
                    'wa_id' => $m->wa_message_id,
                    'target' => $m->target,
                    'status' => $status,
                ]);
            }
        }
    }

    /** "628123:12@s.whatsapp.net" => "628123" */
    private function jidUser(string $jid): string
    {
        if ($jid === '' || str_ends_with($jid, '@lid')) {
            return '';
        }

        return (string) strtok(strtok($jid, '@'), ':');
    }
}
