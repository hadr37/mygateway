<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Message;
use App\Services\Gowa;
use App\Services\MessageDispatcher;
use App\Support\Phone;
use App\Support\SafeUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

/** Fonnte-compatible endpoints, authenticated by device token. */
class GatewayController extends Controller
{
    /** Files stored on the public disk must never be executable by the web server. */
    public const UPLOAD_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', '3gp', 'mov', 'mp3', 'ogg', 'm4a', 'pdf', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar'];

    private function device(Request $request): Device
    {
        return $request->attributes->get('device');
    }

    private function error(string $reason, int $code = 200): JsonResponse
    {
        return response()->json(['status' => false, 'reason' => $reason], $code);
    }

    public function send(Request $request, MessageDispatcher $dispatcher): JsonResponse
    {
        $device = $this->device($request);
        $target = (string) $request->input('target', '');
        if (trim($target) === '') {
            return $this->error('target is required');
        }

        $countryCode = $request->filled('countryCode') ? (string) $request->input('countryCode') : null;
        $recipients = MessageDispatcher::parseTargets($target, $countryCode);
        $invalid = array_values(array_map(fn ($r) => $r['raw'], array_filter($recipients, fn ($r) => ! $r['target'])));

        if (count($recipients) > 1000) {
            return $this->error('maximum 1000 targets per request');
        }

        $url = $request->input('url');
        $filename = $request->input('filename');

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            if (! $file->isValid() || $file->getSize() > 20 * 1024 * 1024) {
                return $this->error('file is invalid or larger than 20MB');
            }
            if (! in_array(strtolower((string) $file->guessExtension()), self::UPLOAD_EXTENSIONS, true)) {
                return $this->error('file type is not allowed');
            }
            $path = $file->store('uploads/'.$device->user_id, 'public');
            $url = Storage::disk('public')->url($path);
            $filename ??= $file->getClientOriginalName();
        } elseif ($url && ! SafeUrl::allowed($url)) {
            return $this->error('url is not allowed');
        }

        $schedule = null;
        if ($request->filled('schedule')) {
            $ts = (int) $request->input('schedule');
            if ($ts <= 0) {
                return $this->error('schedule must be a unix timestamp');
            }
            // Unix time is absolute; store it in the app timezone like every other date.
            $schedule = Carbon::createFromTimestamp($ts, config('app.timezone'));
        }

        try {
            $messages = $dispatcher->queue(
                $device,
                $recipients,
                $request->input('message'),
                $url,
                $filename,
                $schedule,
                MessageDispatcher::parseDelay($request->input('delay')),
            );
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }

        return response()->json([
            'status' => true,
            'detail' => 'success! message in queue',
            'id' => array_map(fn (Message $m) => $m->id, $messages),
            'process' => 'pending',
            'target' => array_map(fn (Message $m) => $m->target, $messages),
            'invalid' => $invalid,
            'quota' => $device->user->isAdmin() ? 'unlimited' : $device->user->fresh()->quota,
        ]);
    }

    public function validateNumbers(Request $request, Gowa $gowa): JsonResponse
    {
        $device = $this->device($request);
        if (! $device->isConnected()) {
            return $this->error('device disconnected');
        }

        $countryCode = $request->filled('countryCode') ? (string) $request->input('countryCode') : null;
        $targets = MessageDispatcher::parseTargets((string) $request->input('target', ''), $countryCode);
        if ($targets === []) {
            return $this->error('target is required');
        }
        if (count($targets) > 100) {
            return $this->error('maximum 100 targets per request');
        }

        $registered = $notRegistered = [];
        foreach ($targets as $t) {
            if (! $t['target'] || Phone::isGroup($t['target'])) {
                $notRegistered[] = $t['raw'];

                continue;
            }
            try {
                $gowa->isOnWhatsApp($device, $t['target']) ? $registered[] = $t['target'] : $notRegistered[] = $t['target'];
            } catch (Throwable $e) {
                return $this->error($e->getMessage());
            }
        }

        return response()->json(['status' => true, 'registered' => $registered, 'not_registered' => $notRegistered]);
    }

    public function deviceInfo(Request $request): JsonResponse
    {
        $device = $this->device($request);
        $user = $device->user;

        return response()->json([
            'status' => true,
            'device' => $device->phone,
            'name' => $device->name,
            'device_status' => $device->isConnected() ? 'connect' : 'disconnect',
            'quota' => $user->isAdmin() ? 'unlimited' : $user->quota,
            'package' => $user->isAdmin() ? 'admin' : $user->package?->name,
            'expired' => $user->package_expires_at?->toDateString(),
            'messages' => $device->messages()->where('direction', 'out')->count(),
        ]);
    }

    public function messageStatus(Request $request): JsonResponse
    {
        $device = $this->device($request);
        $message = $device->messages()->whereKey((int) $request->input('id'))->first();
        if (! $message) {
            return $this->error('message not found');
        }

        return response()->json([
            'status' => true,
            'id' => $message->id,
            'target' => $message->target,
            'message_status' => $message->status,
            'reason' => $message->error,
            'scheduled_at' => $message->scheduled_at?->toIso8601String(),
            'sent_at' => $message->sent_at?->toIso8601String(),
            'delivered_at' => $message->delivered_at?->toIso8601String(),
            'read_at' => $message->read_at?->toIso8601String(),
        ]);
    }

    public function groups(Request $request, Gowa $gowa): JsonResponse
    {
        $device = $this->device($request);
        if (! $device->isConnected()) {
            return $this->error('device disconnected');
        }

        try {
            return response()->json(['status' => true, 'data' => $gowa->groups($device)]);
        } catch (Throwable $e) {
            return $this->error($e->getMessage());
        }
    }

    public function qr(Request $request, Gowa $gowa): JsonResponse
    {
        $device = $this->device($request);
        try {
            if ($gowa->refresh($device)->isConnected()) {
                return $this->error('device already connected');
            }
            $qr = $gowa->loginQr($device);

            return response()->json(['status' => true, 'url' => $qr['qr'], 'duration' => $qr['duration']]);
        } catch (Throwable $e) {
            return $this->error($e->getMessage());
        }
    }

    public function disconnect(Request $request, Gowa $gowa): JsonResponse
    {
        $device = $this->device($request);
        try {
            $gowa->logout($device);
        } catch (Throwable $e) {
            return $this->error($e->getMessage());
        }
        $device->forceFill(['status' => 'disconnected', 'connected_at' => null])->save();

        return response()->json(['status' => true, 'detail' => 'device disconnected']);
    }
}
