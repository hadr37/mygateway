<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fonnte-style auth: the device token goes in the Authorization header
 * (raw or "Bearer <token>"), or in a "token" field.
 */
class DeviceToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = trim((string) ($request->header('Authorization') ?: $request->input('token')));
        $token = preg_replace('/^Bearer\s+/i', '', $token);

        $device = $token !== '' ? Device::with('user.package')->where('token', $token)->first() : null;
        if (! $device || ! $device->user?->is_active) {
            return response()->json(['status' => false, 'reason' => 'invalid token'], 401);
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
