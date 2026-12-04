@extends('layouts.app')
@section('title', 'Autoreply')
@section('content')
@php $types = \App\Models\Autoreply::MATCH_TYPES; @endphp
<form method="POST" action="{{ route('autoreplies.store') }}" enctype="multipart/form-data" class="rounded-lg bg-white border p-5 space-y-3 max-w-3xl">
    @csrf
    <h2 class="font-semibold">Tambah aturan</h2>
    <div class="grid sm:grid-cols-3 gap-3">
        <select name="device_id" class="rounded border border-slate-300 px-3 py-2">
            <option value="">Semua perangkat</option>
            @foreach ($devices as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
        </select>
        <select name="match_type" class="rounded border border-slate-300 px-3 py-2">
            @foreach ($types as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
        </select>
        <input name="keyword" placeholder="halo|hai|ping" class="rounded border border-slate-300 px-3 py-2">
    </div>
    <textarea name="reply" rows="3" required placeholder="Balasan otomatis…" class="w-full rounded border border-slate-300 px-3 py-2"></textarea>
    <div>
        <label class="block text-sm font-medium mb-1">Lampiran (opsional)</label>
        <input type="file" name="file" accept="{{ \App\Support\MediaFile::acceptAttribute() }}" class="w-full rounded border border-slate-300 px-3 py-2 text-sm">
        <p class="text-xs text-slate-500 mt-1">Gambar, video, PDF, atau dokumen lain, maks 20 MB.</p>
    </div>
    <div class="flex gap-4 text-sm">
        <label class="flex items-center gap-2"><input type="checkbox" name="only_private" value="1" checked> Hanya chat pribadi (abaikan grup)</label>
        <input type="hidden" name="is_active" value="1">
    </div>
    <p class="text-xs text-slate-500">Beberapa kata kunci dipisah <code>|</code>. Aturan "Semua pesan" dipakai paling akhir sebagai balasan default. Autoreply juga harus aktif di pengaturan perangkat.</p>
    <button class="rounded bg-emerald-600 px-4 py-2 text-white font-semibold">Simpan</button>
</form>

<div class="rounded-lg bg-white border overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-slate-500">
            <tr><th class="p-3">Perangkat</th><th class="p-3">Cocok</th><th class="p-3">Kata kunci</th><th class="p-3">Balasan</th><th class="p-3">Dipakai</th><th class="p-3">Status</th><th class="p-3"></th></tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($rules as $r)
            <tr class="align-top">
                <td class="p-3">{{ $r->device?->name ?? 'Semua' }}</td>
                <td class="p-3">{{ $types[$r->match_type] ?? $r->match_type }}</td>
                <td class="p-3 font-mono">{{ $r->keyword }}</td>
                <td class="p-3 max-w-md whitespace-pre-line">{{ $r->reply }}@if ($r->media_path)<div class="text-xs text-sky-700 break-all">Lampiran: {{ $r->filename }}</div>@endif</td>
                <td class="p-3">{{ $r->hits }}×</td>
                <td class="p-3">
                    <form method="POST" action="{{ route('autoreplies.toggle', $r) }}">@csrf
                        <button class="text-xs rounded px-2 py-0.5 {{ $r->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $r->is_active ? 'aktif' : 'nonaktif' }}</button>
                    </form>
                </td>
                <td class="p-3">
                    <form method="POST" action="{{ route('autoreplies.destroy', $r) }}" onsubmit="return confirm('Hapus aturan?')">@csrf @method('DELETE')<button class="text-red-700 underline">Hapus</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="p-6 text-center text-slate-500">Belum ada aturan autoreply.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
