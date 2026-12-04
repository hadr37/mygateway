@extends('layouts.app')
@section('title', 'Perangkat: '.$device->name)
@section('content')
@if ($gowaError)
    <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-red-800">Mesin GOWA tidak bisa dihubungi: {{ $gowaError }}</div>
@endif

<div class="grid lg:grid-cols-2 gap-4">
    <div class="rounded-lg bg-white border p-5"
         x-data="deviceConnect(@js(route('devices.qr', $device)), @js(route('devices.status', $device)), @js(route('devices.pair-code', $device)), @js($device->status))"
         x-init="start()">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold">Koneksi WhatsApp</h2>
            <span class="text-sm" x-text="status === 'connected' ? '🟢 Terhubung' : '⚪ Belum terhubung'"></span>
        </div>

        <template x-if="status === 'connected'">
            <div class="mt-4 space-y-3">
                <p>Nomor: <b>{{ $device->phone ?? '-' }}</b> <span class="text-slate-500" x-show="phone" x-text="'(' + phone + ')'"></span></p>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('devices.reconnect', $device) }}">@csrf<button class="rounded border px-3 py-1.5 text-sm">Reconnect</button></form>
                    <form method="POST" action="{{ route('devices.disconnect', $device) }}" onsubmit="return confirm('Putuskan perangkat dari WhatsApp?')">@csrf<button class="rounded border border-red-300 text-red-700 px-3 py-1.5 text-sm">Putuskan</button></form>
                </div>
            </div>
        </template>

        <template x-if="status !== 'connected'">
            <div class="mt-4 space-y-4">
                <p class="text-sm text-slate-600">Di HP: WhatsApp → <b>Perangkat tertaut</b> → <b>Tautkan perangkat</b>, lalu scan QR ini.</p>
                <div class="flex justify-center">
                    <img x-show="qr" :src="qr" alt="QR" class="w-64 h-64 border rounded">
                    <div x-show="!qr && !error" class="w-64 h-64 flex items-center justify-center text-slate-400 border rounded">Memuat QR…</div>
                </div>
                <p x-show="error" x-text="error" class="text-sm text-red-600"></p>
                <button @click="loadQr()" class="rounded border px-3 py-1.5 text-sm">Muat ulang QR</button>
                <div class="border-t pt-4">
                    <p class="text-sm mb-2">Atau pakai kode pairing (tanpa scan):</p>
                    <div class="flex gap-2">
                        <input x-model="pairPhone" placeholder="08123456789" class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                        <button @click="pair()" class="rounded bg-slate-700 text-white px-3 py-1.5 text-sm">Minta kode</button>
                    </div>
                    <p x-show="pairCodeValue" class="mt-2 text-lg font-mono font-bold tracking-widest" x-text="pairCodeValue"></p>
                </div>
            </div>
        </template>
    </div>

    <div class="rounded-lg bg-white border p-5 space-y-3" x-data="{ show: false }">
        <h2 class="font-semibold">Token API</h2>
        <p class="text-sm text-slate-600">Kirim di header <code>Authorization</code>. Rahasiakan token ini.</p>
        <div class="flex gap-2 items-center">
            <input readonly :type="show ? 'text' : 'password'" value="{{ $device->token }}" class="flex-1 font-mono rounded border border-slate-300 px-3 py-2 text-sm">
            <button @click="show = !show" class="rounded border px-3 py-2 text-sm" x-text="show ? 'Sembunyikan' : 'Lihat'"></button>
            <button @click="navigator.clipboard.writeText(@js($device->token))" class="rounded border px-3 py-2 text-sm">Salin</button>
        </div>
        <form method="POST" action="{{ route('devices.token', $device) }}" onsubmit="return confirm('Buat token baru? Token lama langsung tidak berlaku.')">@csrf
            <button class="text-sm text-red-700 underline">Buat ulang token</button>
        </form>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-4">
    <form method="POST" action="{{ route('devices.update', $device) }}" class="rounded-lg bg-white border p-5 space-y-3">
        @csrf @method('PUT')
        <h2 class="font-semibold">Pengaturan</h2>
        <div>
            <label class="block text-sm font-medium mb-1">Nama</label>
            <input name="name" value="{{ old('name', $device->name) }}" required class="w-full rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Webhook URL (pesan masuk & status)</label>
            <input name="webhook_url" value="{{ old('webhook_url', $device->webhook_url) }}" placeholder="https://aplikasi-anda.com/webhook" class="w-full rounded border border-slate-300 px-3 py-2">
            <p class="text-xs text-slate-500 mt-1">Ditandatangani dengan header <code>X-Gateway-Signature: sha256=HMAC(body, token)</code>.</p>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="autoreply_enabled" value="1" @checked($device->autoreply_enabled)> Aktifkan autoreply</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="forward_group_messages" value="1" @checked($device->forward_group_messages)> Teruskan pesan grup ke webhook</label>
        <button class="rounded bg-emerald-600 px-4 py-2 text-white font-semibold">Simpan</button>
    </form>

    <div class="space-y-4">
        <form method="POST" action="{{ route('devices.test', $device) }}" class="rounded-lg bg-white border p-5 space-y-3">
            @csrf
            <h2 class="font-semibold">Tes kirim</h2>
            <input name="target" placeholder="08123456789" required class="w-full rounded border border-slate-300 px-3 py-2">
            <textarea name="message" rows="3" required class="w-full rounded border border-slate-300 px-3 py-2">Tes pesan dari {{ config('app.name') }}</textarea>
            <button class="rounded bg-slate-700 px-4 py-2 text-white font-semibold" @disabled(! $device->isConnected())>Kirim</button>
        </form>

        <form method="POST" action="{{ route('devices.destroy', $device) }}" onsubmit="return confirm('Hapus perangkat ini beserta sesi dan riwayatnya?')" class="rounded-lg bg-white border border-red-200 p-5">
            @csrf @method('DELETE')
            <h2 class="font-semibold text-red-700">Hapus perangkat</h2>
            <p class="text-sm text-slate-600 my-2">Logout dari WhatsApp dan hapus semua data perangkat ini.</p>
            <button class="rounded bg-red-600 px-4 py-2 text-white font-semibold">Hapus</button>
        </form>
    </div>
</div>

<script>
function deviceConnect(qrUrl, statusUrl, pairUrl, initial) {
    return {
        status: initial, qr: null, error: null, phone: null, pairPhone: '', pairCodeValue: null, timer: null, qrTimer: null,
        start() {
            if (this.status !== 'connected') this.loadQr();
            this.timer = setInterval(() => this.poll(), 4000);
        },
        async poll() {
            const r = await fetch(statusUrl, { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const d = await r.json();
            if (d.status === 'connected' && this.status !== 'connected') { location.reload(); }
            this.status = d.status; this.phone = d.phone;
        },
        async loadQr() {
            this.error = null; this.qr = null; clearTimeout(this.qrTimer);
            const r = await fetch(qrUrl, { headers: { Accept: 'application/json' } });
            const d = await r.json();
            if (d.connected) { location.reload(); return; }
            if (!r.ok) { this.error = d.error || 'Gagal memuat QR'; return; }
            this.qr = d.qr;
            this.qrTimer = setTimeout(() => { if (this.status !== 'connected') this.loadQr(); }, (d.duration || 30) * 1000);
        },
        async pair() {
            this.pairCodeValue = null; this.error = null;
            const r = await fetch(pairUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ phone: this.pairPhone }) });
            const d = await r.json();
            if (!r.ok) { this.error = d.error || 'Gagal'; return; }
            this.pairCodeValue = d.code;
        },
    };
}
</script>
@endsection
