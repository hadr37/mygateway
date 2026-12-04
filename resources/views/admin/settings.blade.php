@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
@php $logoUrl = \App\Support\Branding::logoUrl(); @endphp
<div class="mb-6 rounded-lg bg-white border p-5 space-y-4 max-w-2xl">
    <div>
        <h2 class="font-semibold">Logo</h2>
        <p class="text-sm text-slate-600 mt-1">Tampil di sidebar, halaman masuk/daftar, halaman depan, dan sebagai ikon tab browser. Gunakan gambar persegi agar rapi.</p>
    </div>
    <div class="flex items-center gap-4">
        <div class="grid place-items-center w-16 h-16 rounded-lg border bg-slate-50 overflow-hidden">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="Logo saat ini" class="max-w-full max-h-full object-contain">
            @else
                <span class="text-xs text-slate-400 text-center">Bawaan</span>
            @endif
        </div>
        <form method="POST" action="{{ route('admin.settings.logo') }}" enctype="multipart/form-data" class="flex-1 space-y-2">
            @csrf
            <input type="file" name="logo" required accept=".png,.jpg,.jpeg,.webp" class="w-full rounded border border-slate-300 px-3 py-2 text-sm">
            <p class="text-xs text-slate-500">PNG, JPG, atau WebP, maks {{ \App\Support\Branding::LOGO_MAX_KILOBYTES / 1024 }} MB.</p>
            <button class="rounded bg-emerald-600 px-4 py-2 text-white font-semibold">Unggah logo</button>
        </form>
    </div>
    @if ($logoUrl)
        <form method="POST" action="{{ route('admin.settings.logo.destroy') }}">
            @csrf @method('DELETE')
            <button class="text-sm text-red-600 hover:underline">Kembalikan ke logo bawaan</button>
        </form>
    @endif
</div>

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

<form method="POST" action="{{ route('admin.settings.watermark') }}" class="mt-6 rounded-lg bg-white border p-5 space-y-4 max-w-2xl">
    @csrf @method('PUT')
    <div>
        <h2 class="font-semibold">Watermark pesan</h2>
        <p class="text-sm text-slate-600 mt-1">Ditambahkan sebagai satu baris di bawah setiap pesan (atau caption media) yang dikirim pelanggan lewat gateway, dipisah satu baris kosong. Pesan dari akun admin tidak diberi watermark. Link otomatis bisa diklik di WhatsApp. WhatsApp tidak mendukung teks rata kanan, jadi watermark tampil rata kiri.</p>
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="watermark_enabled" value="0">
        <input type="checkbox" name="watermark_enabled" value="1" @checked(old('watermark_enabled', \App\Support\Watermark::enabled()))> Aktifkan watermark
    </label>
    <div class="grid sm:grid-cols-2 gap-4">
        <label class="text-sm">
            <span class="block font-medium mb-1">Teks</span>
            <input name="watermark_text" maxlength="100" value="{{ old('watermark_text', \App\Support\Watermark::text()) }}" placeholder="{{ \App\Support\Watermark::DEFAULT_TEXT }}" class="w-full rounded border border-slate-300 px-3 py-2">
        </label>
        <label class="text-sm">
            <span class="block font-medium mb-1">Link web</span>
            <input type="url" name="watermark_url" value="{{ old('watermark_url', \App\Support\Watermark::url()) }}" placeholder="https://mygateway.id" class="w-full rounded border border-slate-300 px-3 py-2">
        </label>
    </div>
    <div class="text-sm">
        <span class="block font-medium mb-1">Contoh hasil</span>
        <div class="rounded bg-emerald-50 border border-emerald-100 p-3 whitespace-pre-line text-slate-700">Halo Budi, pesanan Anda sudah dikirim.

@if (\App\Support\Watermark::footer()){{ \App\Support\Watermark::footer() }}@else<span class="text-slate-400">(watermark nonaktif)</span>@endif</div>
        <p class="text-xs text-slate-500 mt-1">Teks di antara <code>_…_</code> tampil miring di WhatsApp. Kosongkan link bila belum punya domain; watermark tampil tanpa link.</p>
    </div>
    <button class="rounded bg-emerald-600 px-4 py-2 text-white font-semibold">Simpan watermark</button>
</form>
@endsection
