@extends('layouts.app')
@section('title', 'Paket')
@section('content')
<p class="text-slate-600">Kuota dihitung per pesan yang berhasil terkirim. Untuk upgrade atau perpanjang, hubungi admin; paket akan diaktifkan dari panel admin.</p>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ($packages as $p)
        <div class="rounded-lg bg-white border p-5 {{ $user->package_id === $p->id ? 'ring-2 ring-emerald-500' : '' }}">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold">{{ $p->name }}</h2>
                @if ($user->package_id === $p->id)<span class="text-xs rounded bg-emerald-100 text-emerald-800 px-2 py-0.5">Paket Anda</span>@endif
            </div>
            <div class="text-2xl font-bold mt-2">{{ $p->price ? 'Rp'.number_format($p->price, 0, ',', '.') : 'Gratis' }}</div>
            <div class="text-sm text-slate-500">/ {{ $p->duration_days }} hari</div>
            <ul class="mt-4 text-sm space-y-1">
                <li>✔ {{ number_format($p->quota) }} pesan</li>
                <li>✔ {{ $p->max_devices }} perangkat</li>
                <li>✔ API, broadcast, autoreply, webhook</li>
            </ul>
            @if ($p->description)<p class="mt-3 text-sm text-slate-600">{{ $p->description }}</p>@endif
        </div>
    @endforeach
</div>
@endsection
