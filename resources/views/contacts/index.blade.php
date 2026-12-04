@extends('layouts.app')
@section('title', 'Kontak')
@section('content')
<div class="grid lg:grid-cols-2 gap-4">
    <form method="POST" action="{{ route('contacts.store') }}" class="rounded-lg bg-white border p-5 space-y-3">
        @csrf
        <h2 class="font-semibold">Tambah kontak</h2>
        <div class="grid sm:grid-cols-2 gap-3">
            <input name="name" placeholder="Nama" class="rounded border border-slate-300 px-3 py-2">
            <input name="phone" placeholder="08123456789" required class="rounded border border-slate-300 px-3 py-2">
            <input name="group_name" list="groups" placeholder="Grup (mis. Pelanggan)" class="rounded border border-slate-300 px-3 py-2">
            <input name="variables" placeholder="var1|var2 (opsional)" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <datalist id="groups">@foreach ($groups as $g)<option value="{{ $g }}">@endforeach</datalist>
        <button class="rounded bg-emerald-600 px-4 py-2 text-white font-semibold">Simpan</button>
    </form>

    <form method="POST" action="{{ route('contacts.import') }}" enctype="multipart/form-data" class="rounded-lg bg-white border p-5 space-y-3">
        @csrf
        <h2 class="font-semibold">Impor CSV</h2>
        <p class="text-sm text-slate-600">Kolom: <code>nomor,nama,grup,var1,var2,…</code>. Baris judul boleh ada. Pemisah koma atau titik koma.</p>
        <input type="file" name="file" accept=".csv,.txt" required class="text-sm">
        <input name="group_name" list="groups" placeholder="Paksa semua ke grup… (opsional)" class="w-full rounded border border-slate-300 px-3 py-2">
        <button class="rounded bg-slate-700 px-4 py-2 text-white font-semibold">Impor</button>
    </form>
</div>

<form method="GET" class="flex flex-wrap gap-3 items-center text-sm">
    <select name="group" class="rounded border border-slate-300 px-2 py-1.5" onchange="this.form.submit()">
        <option value="">Semua grup</option>
        @foreach ($groups as $g)<option value="{{ $g }}" @selected(request('group') === $g)>{{ $g }}</option>@endforeach
    </select>
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama / nomor" class="rounded border border-slate-300 px-2 py-1.5">
    <button class="rounded bg-slate-700 px-4 py-1.5 text-white">Cari</button>
    <span class="text-slate-500">{{ $contacts->total() }} kontak</span>
</form>
@if (request('group'))
    <form method="POST" action="{{ route('contacts.destroy-group') }}" onsubmit="return confirm('Hapus semua kontak di grup ini?')">
        @csrf @method('DELETE')
        <input type="hidden" name="group" value="{{ request('group') }}">
        <button class="text-sm text-red-700 underline">Hapus semua kontak di grup "{{ request('group') }}"</button>
    </form>
@endif

<div class="rounded-lg bg-white border overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-slate-500">
            <tr><th class="p-3">Nama</th><th class="p-3">Nomor</th><th class="p-3">Grup</th><th class="p-3">Variabel</th><th class="p-3"></th></tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($contacts as $c)
            <tr x-data="{ edit: false }">
                <template x-if="!edit">
                    <td class="p-3">{{ $c->name ?? '-' }}</td>
                </template>
                <template x-if="!edit"><td class="p-3 font-mono">{{ $c->phone }}</td></template>
                <template x-if="!edit"><td class="p-3">{{ $c->group_name ?? '-' }}</td></template>
                <template x-if="!edit"><td class="p-3 text-slate-500">{{ $c->variables ? implode(' | ', $c->variables) : '' }}</td></template>
                <template x-if="!edit">
                    <td class="p-3 text-right whitespace-nowrap">
                        <button @click="edit = true" class="text-emerald-700 underline mr-2">Ubah</button>
                        <form method="POST" action="{{ route('contacts.destroy', $c) }}" class="inline" onsubmit="return confirm('Hapus kontak?')">@csrf @method('DELETE')<button class="text-red-700 underline">Hapus</button></form>
                    </td>
                </template>
                <template x-if="edit">
                    <td colspan="5" class="p-3">
                        <form method="POST" action="{{ route('contacts.update', $c) }}" class="flex flex-wrap gap-2">
                            @csrf @method('PUT')
                            <input name="name" value="{{ $c->name }}" placeholder="Nama" class="rounded border border-slate-300 px-2 py-1">
                            <input name="phone" value="{{ $c->phone }}" required class="rounded border border-slate-300 px-2 py-1">
                            <input name="group_name" value="{{ $c->group_name }}" list="groups" placeholder="Grup" class="rounded border border-slate-300 px-2 py-1">
                            <input name="variables" value="{{ $c->variables ? implode('|', $c->variables) : '' }}" placeholder="var1|var2" class="rounded border border-slate-300 px-2 py-1">
                            <button class="rounded bg-emerald-600 px-3 py-1 text-white">Simpan</button>
                            <button type="button" @click="edit = false" class="rounded border px-3 py-1">Batal</button>
                        </form>
                    </td>
                </template>
            </tr>
        @empty
            <tr><td colspan="5" class="p-6 text-center text-slate-500">Belum ada kontak.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $contacts->links() }}
@endsection
