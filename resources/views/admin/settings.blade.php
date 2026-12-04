@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="rounded-lg bg-white border p-5 space-y-4 max-w-2xl">
    @csrf @method('PUT')
    <div>
        <h2 class="font-semibold">Jeda acak antar pesan</h2>
        <p class="text-sm text-slate-600 mt-1">Berlaku untuk semua pengguna: API <code class="bg-slate-100 px-1">/send</code>, Kirim Pesan, dan Broadcast. Jeda selalu aktif. Pengguna boleh memilih jeda sendiri, tapi hanya di dalam rentang ini. Bila tidak diisi, dipakai jeda acak dari minimal sampai maksimal.</p>
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <label class="text-sm">
            <span class="block font-medium mb-1">Jeda minimal (detik)</span>
            <input type="number" name="delay_min" min="{{ \App\Services\MessageDispatcher::LIMIT_MIN }}" max="{{ \App\Services\MessageDispatcher::LIMIT_MAX }}" value="{{ old('delay_min', $delay[0]) }}" required class="w-full rounded border border-slate-300 px-3 py-2">
        </label>
        <label class="text-sm">
            <span class="block font-medium mb-1">Jeda maksimal (detik)</span>
            <input type="number" name="delay_max" min="{{ \App\Services\MessageDispatcher::LIMIT_MIN }}" max="{{ \App\Services\MessageDispatcher::LIMIT_MAX }}" value="{{ old('delay_max', $delay[1]) }}" required class="w-full rounded border border-slate-300 px-3 py-2">
        </label>
    </div>
    <p class="text-xs text-slate-500">Rentang yang diizinkan {{ \App\Services\MessageDispatcher::LIMIT_MIN }}–{{ \App\Services\MessageDispatcher::LIMIT_MAX }} detik. Bawaan: {{ implode('–', \App\Services\MessageDispatcher::DEFAULT_DELAY) }} detik.</p>
    <button class="rounded bg-emerald-600 px-4 py-2 text-white font-semibold">Simpan</button>
</form>
@endsection
