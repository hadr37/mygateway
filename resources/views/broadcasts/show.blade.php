@extends('layouts.app')
@section('title', 'Broadcast: '.$broadcast->name)
@section('content')
@php $done = $broadcast->sent + $broadcast->failed; $pct = $broadcast->total ? round($done / $broadcast->total * 100) : 0; @endphp
<div class="rounded-lg bg-white border p-5 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-sm text-slate-500">Perangkat {{ $broadcast->device?->name }} · mulai {{ $broadcast->starts_at?->format('d/m/Y H:i') }} · jeda {{ $broadcast->delay_min }}–{{ $broadcast->delay_max }} dtk</div>
            <div class="mt-1"><x-status :value="$broadcast->status" /> {{ $broadcast->sent }} terkirim, {{ $broadcast->failed }} gagal dari {{ $broadcast->total }}</div>
        </div>
        @if ($broadcast->status === 'running')
            <form method="POST" action="{{ route('broadcasts.cancel', $broadcast) }}" onsubmit="return confirm('Hentikan broadcast? Pesan yang belum terkirim dibatalkan.')">@csrf
                <button class="rounded border border-red-300 text-red-700 px-4 py-2">Hentikan</button>
            </form>
        @endif
    </div>
    <div class="w-full bg-slate-100 rounded h-3"><div class="bg-emerald-500 h-3 rounded" style="width: {{ $pct }}%"></div></div>
    @if ($broadcast->message)<pre class="whitespace-pre-wrap text-sm bg-slate-50 rounded p-3">{{ $broadcast->message }}</pre>@endif
</div>

<div class="rounded-lg bg-white border overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-slate-500"><tr><th class="p-3">Jadwal</th><th class="p-3">Target</th><th class="p-3">Pesan</th><th class="p-3">Status</th></tr></thead>
        <tbody class="divide-y">
        @foreach ($messages as $m)
            <tr class="align-top">
                <td class="p-3 whitespace-nowrap">{{ $m->scheduled_at?->format('d/m H:i:s') }}</td>
                <td class="p-3">{{ $m->target }}@if ($m->name)<div class="text-xs text-slate-500">{{ $m->name }}</div>@endif</td>
                <td class="p-3 max-w-md whitespace-pre-line">{{ \Illuminate\Support\Str::limit($m->message, 120) }}</td>
                <td class="p-3"><x-status :value="$m->status" />@if ($m->error)<div class="text-xs text-red-600">{{ $m->error }}</div>@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
{{ $messages->links() }}
@endsection
