@extends('layouts.app')
@section('title', 'Perangkat')
@section('content')
<div class="rounded-lg bg-white border p-5">
    <form method="POST" action="{{ route('devices.store') }}" class="flex flex-wrap gap-3 items-end">
        @csrf
        <div>
            <label class="block text-sm font-medium mb-1">Nama perangkat baru</label>
            <input name="name" required placeholder="mis. CS Toko" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <button class="rounded bg-emerald-600 px-4 py-2 text-white font-semibold hover:bg-emerald-700" @disabled($devices->count() >= $max)>Tambah perangkat</button>
        <span class="text-sm text-slate-500">{{ $devices->count() }} / {{ $max === PHP_INT_MAX ? '∞' : $max }} perangkat</span>
    </form>
</div>

<div class="rounded-lg bg-white border overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-slate-500">
            <tr><th class="p-3">Nama</th><th class="p-3">Nomor</th><th class="p-3">Status</th><th class="p-3">Pesan</th><th class="p-3">Autoreply</th><th class="p-3"></th></tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($devices as $d)
            <tr>
                <td class="p-3 font-medium">{{ $d->name }}</td>
                <td class="p-3">{{ $d->phone ?? '-' }}</td>
                <td class="p-3"><x-status :value="$d->status" /></td>
                <td class="p-3">{{ number_format($d->messages_count) }}</td>
                <td class="p-3">{{ $d->autoreply_enabled ? 'Aktif' : 'Mati' }}</td>
                <td class="p-3 text-right"><a href="{{ route('devices.show', $d) }}" class="text-emerald-700 underline">Kelola</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-6 text-center text-slate-500">Belum ada perangkat.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
