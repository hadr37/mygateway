@extends('layouts.app')
@section('title', 'Broadcast')
@section('content')
<a href="{{ route('broadcasts.create') }}" class="inline-block rounded bg-emerald-600 px-4 py-2 text-white font-semibold">Buat broadcast</a>

<div class="rounded-lg bg-white border overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-slate-500">
            <tr><th class="p-3">Nama</th><th class="p-3">Perangkat</th><th class="p-3">Mulai</th><th class="p-3">Progres</th><th class="p-3">Status</th><th class="p-3"></th></tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($broadcasts as $b)
            <tr>
                <td class="p-3 font-medium">{{ $b->name }}</td>
                <td class="p-3">{{ $b->device?->name }}</td>
                <td class="p-3">{{ $b->starts_at?->format('d/m/Y H:i') }}</td>
                <td class="p-3">{{ $b->sent }} terkirim · {{ $b->failed }} gagal / {{ $b->total }}</td>
                <td class="p-3"><x-status :value="$b->status" /></td>
                <td class="p-3 text-right"><a href="{{ route('broadcasts.show', $b) }}" class="text-emerald-700 underline">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-6 text-center text-slate-500">Belum ada broadcast.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $broadcasts->links() }}
@endsection
