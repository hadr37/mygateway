@extends('layouts.app')
@section('title', 'Buat Broadcast')
@section('content')
<form method="POST" action="{{ route('broadcasts.store') }}" enctype="multipart/form-data" class="rounded-lg bg-white border p-5 space-y-4 max-w-3xl" x-data="{ audience: @js(old('audience', 'group')) }">
    @csrf
    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium mb-1">Nama broadcast</label>
            <input name="name" value="{{ old('name') }}" required placeholder="Promo Desember" class="w-full rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Perangkat pengirim</label>
            <select name="device_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                @foreach ($devices as $d)<option value="{{ $d->id }}" @selected(old('device_id') == $d->id)>{{ $d->name }} · {{ $d->status }}</option>@endforeach
            </select>
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Penerima</label>
        <div class="flex flex-wrap gap-4 text-sm">
            <label class="flex items-center gap-1"><input type="radio" name="audience" value="group" x-model="audience"> Grup kontak</label>
            <label class="flex items-center gap-1"><input type="radio" name="audience" value="all" x-model="audience"> Semua kontak ({{ $allContacts }})</label>
            <label class="flex items-center gap-1"><input type="radio" name="audience" value="manual" x-model="audience"> Ketik manual</label>
        </div>
        <select x-show="audience === 'group'" name="group_name" class="mt-2 w-full rounded border border-slate-300 px-3 py-2">
            @forelse ($groups as $g)<option value="{{ $g->group_name }}" @selected(old('group_name') === $g->group_name)>{{ $g->group_name }} ({{ $g->total }} kontak)</option>
            @empty<option value="">Belum ada grup kontak</option>@endforelse
        </select>
        <textarea x-show="audience === 'manual'" x-cloak name="targets" rows="4" placeholder="08123456789|Budi&#10;08129876543|Sari" class="mt-2 w-full rounded border border-slate-300 px-3 py-2 font-mono text-sm">{{ old('targets') }}</textarea>
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Pesan</label>
        <x-template-picker />
        <textarea name="message" rows="6" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('message', $templateBody ?? "{Halo|Hai} {name},\n\n") }}</textarea>
        <p class="text-xs text-slate-500 mt-1"><code>{name}</code>, <code>{var1}</code>… diisi dari data kontak. <code>{a|b|c}</code> dipilih acak agar tiap pesan berbeda (mengurangi risiko blokir).</p>
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Lampiran (opsional)</label>
        <input type="file" name="file" accept="{{ \App\Support\MediaFile::acceptAttribute() }}" class="w-full rounded border border-slate-300 px-3 py-2 text-sm">
        <p class="text-xs text-slate-500 mt-1">Gambar, video, PDF, atau dokumen lain, maks 20 MB. Pesan menjadi keterangan (caption).</p>
    </div>
    <div class="grid sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium mb-1">Jeda min (detik)</label>
            <input type="number" name="delay_min" min="{{ $delayBounds[0] }}" max="{{ $delayBounds[1] }}" value="{{ old('delay_min', $delayBounds[0]) }}" class="w-full rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Jeda maks (detik, {{ $delayBounds[0] }}–{{ $delayBounds[1] }})</label>
            <input type="number" name="delay_max" min="{{ $delayBounds[0] }}" max="{{ $delayBounds[1] }}" value="{{ old('delay_max', $delayBounds[1]) }}" class="w-full rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Mulai (opsional)</label>
            <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="w-full rounded border border-slate-300 px-3 py-2">
        </div>
    </div>
    <p class="text-sm text-amber-700">Kirim hanya ke kontak yang sudah setuju menerima pesan. Broadcast ke nomor asing dalam jumlah besar bisa membuat nomor diblokir WhatsApp.</p>
    <button class="rounded bg-emerald-600 px-5 py-2 text-white font-semibold" @disabled($devices->isEmpty())>Jadwalkan broadcast</button>
</form>
@endsection
