@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
    @foreach ([
        ['Perangkat', $stats['devices']],
        ['Terhubung', $stats['connected']],
        ['Terkirim hari ini', $stats['sent_today']],
        ['Gagal hari ini', $stats['failed_today']],
        ['Antrean', $stats['pending']],
        ['Pesan masuk hari ini', $stats['received_today']],
    ] as [$label, $value])
        <div class="rounded-lg bg-white border p-4">
            <div class="text-xs text-slate-500">{{ $label }}</div>
            <div class="text-2xl font-bold mt-1">{{ number_format($value) }}</div>
        </div>
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-4">
    <div class="rounded-lg bg-white border p-5">
        <h2 class="font-semibold mb-3">Paket Anda</h2>
        @if ($user->isAdmin())
            <p>Administrator, tanpa batas kuota dan perangkat.</p>
        @else
            <dl class="text-sm space-y-1">
                <div class="flex justify-between"><dt>Paket</dt><dd class="font-medium">{{ $user->package?->name ?? '-' }}</dd></div>
                <div class="flex justify-between"><dt>Sisa kuota</dt><dd class="font-medium">{{ number_format($user->quota) }} pesan</dd></div>
                <div class="flex justify-between"><dt>Maks. perangkat</dt><dd class="font-medium">{{ $user->maxDevices() }}</dd></div>
                <div class="flex justify-between"><dt>Berlaku sampai</dt><dd class="font-medium {{ $user->packageExpired() ? 'text-red-600' : '' }}">{{ $user->package_expires_at?->format('d M Y H:i') ?? '-' }}</dd></div>
            </dl>
            <a href="{{ route('packages') }}" class="mt-4 inline-block text-sm text-emerald-700 underline">Upgrade / perpanjang</a>
        @endif
    </div>

    <div class="rounded-lg bg-white border p-5 lg:col-span-2">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-semibold">Aktivitas terakhir</h2>
            <a href="{{ route('messages.index') }}" class="text-sm text-emerald-700 underline">Semua laporan</a>
        </div>
        <table class="w-full text-sm">
            <tbody class="divide-y">
            @forelse ($recent as $m)
                <tr>
                    <td class="py-2 pr-2 whitespace-nowrap text-slate-500">{{ $m->created_at->format('d/m H:i') }}</td>
                    <td class="py-2 pr-2">{{ $m->direction === 'in' ? '⬅' : '➡' }} {{ $m->target }}</td>
                    <td class="py-2 pr-2 truncate max-w-xs">{{ \Illuminate\Support\Str::limit($m->message, 60) }}</td>
                    <td class="py-2"><x-status :value="$m->status" /></td>
                </tr>
            @empty
                <tr><td class="py-4 text-slate-500">Belum ada pesan. <a href="{{ route('devices.index') }}" class="underline">Hubungkan perangkat</a> lalu kirim pesan pertama.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
