<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Services\Gowa;
use App\Services\MessageDispatcher;
use App\Support\Phone;
use App\Support\SafeUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class DeviceController extends Controller
{
    public function __construct(private Gowa $gowa) {}

    public function index(Request $request): View
    {
        return view('devices.index', [
            'devices' => $request->user()->devices()->withCount('messages')->latest()->get(),
            'max' => $request->user()->maxDevices(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60']]);
        $user = $request->user();

        if ($user->devices()->count() >= $user->maxDevices()) {
            return back()->with('error', 'Batas perangkat untuk paket Anda sudah tercapai.');
        }

        $device = $user->devices()->make($data);
        $device->save();

        try {
            $this->gowa->createDevice($device);
        } catch (Throwable $e) {
            $device->delete();

            return back()->with('error', 'Gagal membuat perangkat di GOWA: '.$e->getMessage());
        }

        return redirect()->route('devices.show', $device)->with('success', 'Perangkat dibuat. Scan QR untuk menghubungkan.');
    }

    public function show(Device $device): View
    {
        $this->owned($device);
        try {
            $this->gowa->refresh($device);
            $gowaError = null;
        } catch (Throwable $e) {
            $gowaError = $e->getMessage();
        }

        return view('devices.show', compact('device', 'gowaError'));
    }

    public function status(Device $device): JsonResponse
    {
        $this->owned($device);
        try {
            $this->gowa->refresh($device);
        } catch (Throwable $e) {
            return response()->json(['status' => $device->status, 'error' => $e->getMessage()]);
        }

        return response()->json(['status' => $device->status, 'phone' => $device->phone]);
    }

    public function qr(Device $device): JsonResponse
    {
        $this->owned($device);
        try {
            if ($this->gowa->refresh($device)->isConnected()) {
                return response()->json(['connected' => true]);
            }

            return response()->json($this->gowa->loginQr($device));
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }

    public function pairCode(Request $request, Device $device): JsonResponse
    {
        $this->owned($device);
        $phone = Phone::normalize((string) $request->input('phone'));
        if (! $phone || Phone::isGroup($phone)) {
            return response()->json(['error' => 'Nomor tidak valid'], 422);
        }
        try {
            return response()->json(['code' => $this->gowa->loginCode($device, $phone)]);
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        $this->owned($device);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'webhook_url' => ['nullable', 'url', 'max:255'],
        ]);

        if (! empty($data['webhook_url']) && ! SafeUrl::allowed($data['webhook_url'])) {
            return back()->with('error', 'Webhook URL harus http(s) publik, bukan alamat lokal/privat.');
        }

        $device->update([
            ...$data,
            'autoreply_enabled' => $request->boolean('autoreply_enabled'),
            'forward_group_messages' => $request->boolean('forward_group_messages'),
        ]);

        return back()->with('success', 'Pengaturan perangkat disimpan.');
    }

    public function regenerateToken(Device $device): RedirectResponse
    {
        $this->owned($device);
        $device->forceFill(['token' => Device::newToken()])->save();

        return back()->with('success', 'Token baru dibuat. Token lama tidak berlaku lagi.');
    }

    public function disconnect(Device $device): RedirectResponse
    {
        $this->owned($device);
        try {
            $this->gowa->logout($device);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
        $device->forceFill(['status' => 'disconnected', 'connected_at' => null])->save();

        return back()->with('success', 'Perangkat diputus dari WhatsApp.');
    }

    public function reconnect(Device $device): RedirectResponse
    {
        $this->owned($device);
        try {
            $this->gowa->reconnect($device);
            $this->gowa->syncWebhook($device);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Reconnect diminta.');
    }

    public function destroy(Device $device): RedirectResponse
    {
        $this->owned($device);
        try {
            $this->gowa->deleteDevice($device);
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal menghapus di GOWA: '.$e->getMessage());
        }
        $device->delete();

        return redirect()->route('devices.index')->with('success', 'Perangkat dihapus.');
    }

    public function testSend(Request $request, Device $device, MessageDispatcher $dispatcher): RedirectResponse
    {
        $this->owned($device);
        $data = $request->validate(['target' => ['required', 'string'], 'message' => ['required', 'string', 'max:4000']]);

        try {
            $dispatcher->queue($device, MessageDispatcher::parseTargets($data['target']), $data['message'], source: 'web');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pesan masuk antrean. Lihat statusnya di Laporan.');
    }
}
