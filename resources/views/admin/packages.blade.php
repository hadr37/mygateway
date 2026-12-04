@extends('layouts.app')
@section('title', 'Kelola Paket')
@section('content')
@php
    $fields = fn ($p = null) => [
        ['name', 'Nama', 'text', $p?->name],
        ['price', 'Harga (Rp)', 'number', $p?->price ?? 0],
        ['quota', 'Kuota pesan', 'number', $p?->quota ?? 1000],
        ['max_devices', 'Maks perangkat', 'number', $p?->max_devices ?? 1],
        ['duration_days', 'Durasi (hari)', 'number', $p?->duration_days ?? 30],
        ['description', 'Deskripsi', 'text', $p?->description],
    ];
@endphp

<form method="POST" action="{{ route('admin.packages.store') }}" class="rounded-lg bg-white border p-5">
    @csrf
    <h2 class="font-semibold mb-3">Paket baru</h2>
    <div class="grid sm:grid-cols-7 gap-2 text-sm items-end">
        @foreach ($fields() as [$name, $label, $type, $value])
            <label>{{ $label }}<input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" @if ($type === 'number') min="0" @endif @required($name !== 'description') class="w-full rounded border border-slate-300 px-2 py-1"></label>
        @endforeach
        <div class="flex items-center gap-3">
            <label class="flex items-center gap-1"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
            <button class="rounded bg-emerald-600 px-3 py-1.5 text-white">Tambah</button>
        </div>
    </div>
</form>

<div class="space-y-3">
@foreach ($packages as $p)
    <div class="rounded-lg bg-white border p-4">
        <form method="POST" action="{{ route('admin.packages.update', $p) }}" class="grid sm:grid-cols-7 gap-2 text-sm items-end">
            @csrf @method('PUT')
            @foreach ($fields($p) as [$name, $label, $type, $value])
                <label>{{ $label }}<input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" @if ($type === 'number') min="0" @endif @required($name !== 'description') class="w-full rounded border border-slate-300 px-2 py-1"></label>
            @endforeach
            <div class="flex items-center gap-3">
                <label class="flex items-center gap-1"><input type="checkbox" name="is_active" value="1" @checked($p->is_active)> Aktif</label>
                <button class="rounded bg-slate-700 px-3 py-1.5 text-white">Simpan</button>
            </div>
        </form>
        <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
            <span>{{ $p->users_count }} pengguna</span>
            <form method="POST" action="{{ route('admin.packages.destroy', $p) }}" onsubmit="return confirm('Hapus paket?')">@csrf @method('DELETE')<button class="text-red-700 underline">Hapus</button></form>
        </div>
    </div>
@endforeach
</div>
@endsection
