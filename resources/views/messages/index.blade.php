@extends('layouts.app')
@section('title', 'Laporan Pesan')
@section('content')
<form method="GET" class="rounded-lg bg-white border p-4 flex flex-wrap gap-3 items-end text-sm">
    <div>
        <label class="block mb-1">Perangkat</label>
        <select name="device_id" class="rounded border border-slate-300 px-2 py-1.5">
            <option value="">Semua</option>
            @foreach ($devices as $d)<option value="{{ $d->id }}" @selected(request('device_id') == $d->id)>{{ $d->name }}</option>@endforeach
        </select>
    </div>
    <div>
        <label class="block mb-1">Arah</label>
        <select name="direction" class="rounded border border-slate-300 px-2 py-1.5">
            <option value="">Semua</option>
            <option value="out" @selected(request('direction') === 'out')>Keluar</option>
            <option value="in" @selected(request('direction') === 'in')>Masuk</option>
        </select>
    </div>
    <div>
        <label class="block mb-1">Status</label>
        <select name="status" class="rounded border border-slate-300 px-2 py-1.5">
            <option value="">Semua</option>
            @foreach (['pending', 'processing', 'sent', 'delivered', 'read', 'failed', 'cancelled', 'received'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
            @endforeach
        </select>
    </div>
    <div><label class="block mb-1">Dari</label><input type="date" name="from" value="{{ request('from') }}" class="rounded border border-slate-300 px-2 py-1.5"></div>
    <div><label class="block mb-1">Sampai</label><input type="date" name="to" value="{{ request('to') }}" class="rounded border border-slate-300 px-2 py-1.5"></div>
    <div><label class="block mb-1">Cari</label><input name="q" value="{{ request('q') }}" placeholder="nomor / isi" class="rounded border border-slate-300 px-2 py-1.5"></div>
    <button class="rounded bg-slate-700 px-4 py-1.5 text-white">Filter</button>
    <a href="{{ route('messages.export', request()->query()) }}" class="rounded border px-4 py-1.5">Export CSV</a>
</form>

<div class="rounded-lg bg-white border overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-slate-500">
            <tr><th class="p-3">Waktu</th><th class="p-3">Perangkat</th><th class="p-3">Arah</th><th class="p-3">Target</th><th class="p-3">Pesan</th><th class="p-3">Status</th><th class="p-3"></th></tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($messages as $m)
            <tr class="align-top">
                <td class="p-3 whitespace-nowrap">
                    {{ $m->created_at->format('d/m/Y H:i') }}
                    @if ($m->status === 'pending' && $m->scheduled_at?->isFuture())<div class="text-xs text-amber-700">jadwal {{ $m->scheduled_at->format('d/m H:i:s') }}</div>@endif
                </td>
                <td class="p-3">{{ $m->device?->name }}</td>
                <td class="p-3">{{ $m->direction === 'in' ? 'Masuk' : 'Keluar' }} <div class="text-xs text-slate-400">{{ $m->source }}</div></td>
                <td class="p-3">{{ $m->target }}@if ($m->name)<div class="text-xs text-slate-500">{{ $m->name }}</div>@endif</td>
                <td class="p-3 max-w-md whitespace-pre-line break-words">{{ \Illuminate\Support\Str::limit($m->message, 200) }}@if ($m->media_path)<div class="text-xs text-sky-700 break-all">Lampiran: {{ $m->filename }}</div>@endif</td>
                <td class="p-3"><x-status :value="$m->status" />@if ($m->error)<div class="text-xs text-red-600 mt-1">{{ $m->error }}</div>@endif</td>
                <td class="p-3">
                    @if ($m->status === 'pending')
                        <form method="POST" action="{{ route('messages.cancel', $m) }}">@csrf<button class="text-xs text-red-700 underline">Batal</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="p-6 text-center text-slate-500">Tidak ada pesan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $messages->links() }}
@endsection
