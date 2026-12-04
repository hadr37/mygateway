@extends('layouts.app')
@section('title', 'Kelola Pengguna')
@section('content')
<form method="GET" class="flex gap-2 text-sm">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama / email" class="rounded border border-slate-300 px-2 py-1.5">
    <button class="rounded bg-slate-700 px-4 py-1.5 text-white">Cari</button>
</form>

<div class="space-y-3">
@foreach ($users as $u)
    <div class="rounded-lg bg-white border p-4" x-data="{ open: false }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="font-medium">{{ $u->name }} <span class="text-slate-500 font-normal">{{ $u->email }}</span>
                    @if ($u->isAdmin())<span class="ml-1 text-xs rounded bg-violet-100 text-violet-800 px-2">admin</span>@endif
                    @unless ($u->is_active)<span class="ml-1 text-xs rounded bg-red-100 text-red-800 px-2">nonaktif</span>@endunless
                </div>
                <div class="text-sm text-slate-500">
                    {{ $u->package?->name ?? 'Tanpa paket' }} · kuota {{ number_format($u->quota) }} · {{ $u->devices_count }} perangkat ·
                    s/d <span class="{{ $u->packageExpired() ? 'text-red-600' : '' }}">{{ $u->package_expires_at?->format('d/m/Y') ?? '-' }}</span>
                </div>
            </div>
            <div class="flex gap-2 items-center">
                <form method="POST" action="{{ route('admin.users.package', $u) }}" class="flex gap-2">
                    @csrf
                    <select name="package_id" class="rounded border border-slate-300 px-2 py-1 text-sm">
                        @foreach ($packages as $p)<option value="{{ $p->id }}" @selected($u->package_id === $p->id)>{{ $p->name }}</option>@endforeach
                    </select>
                    <button class="rounded bg-emerald-600 px-3 py-1 text-white text-sm" onclick="return confirm('Aktifkan/perpanjang paket ini? Kuota paket akan ditambahkan.')">Aktifkan paket</button>
                </form>
                <button @click="open = !open" class="rounded border px-3 py-1 text-sm">Ubah manual</button>
            </div>
        </div>
        <form x-show="open" x-cloak method="POST" action="{{ route('admin.users.update', $u) }}" class="mt-3 grid sm:grid-cols-6 gap-2 text-sm items-end">
            @csrf @method('PUT')
            <label>Peran<select name="role" class="w-full rounded border border-slate-300 px-2 py-1"><option value="user" @selected($u->role === 'user')>user</option><option value="admin" @selected($u->role === 'admin')>admin</option></select></label>
            <label>Paket<select name="package_id" class="w-full rounded border border-slate-300 px-2 py-1"><option value="">-</option>@foreach ($packages as $p)<option value="{{ $p->id }}" @selected($u->package_id === $p->id)>{{ $p->name }}</option>@endforeach</select></label>
            <label>Kuota<input type="number" name="quota" min="0" value="{{ $u->quota }}" class="w-full rounded border border-slate-300 px-2 py-1"></label>
            <label>Berlaku s/d<input type="datetime-local" name="package_expires_at" value="{{ $u->package_expires_at?->format('Y-m-d\TH:i') }}" class="w-full rounded border border-slate-300 px-2 py-1"></label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($u->is_active)> Aktif</label>
            <button class="rounded bg-slate-700 px-3 py-1.5 text-white">Simpan</button>
        </form>
    </div>
@endforeach
</div>
{{ $users->links() }}
@endsection
