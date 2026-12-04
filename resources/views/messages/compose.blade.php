@extends('layouts.app')
@section('title', 'Kirim Pesan')
@section('content')
<form method="POST" action="{{ route('messages.send') }}" enctype="multipart/form-data" class="rounded-lg bg-white border p-5 space-y-4 max-w-3xl">
    @csrf
    <div>
        <label class="block text-sm font-medium mb-1">Perangkat</label>
        <select name="device_id" required class="w-full rounded border border-slate-300 px-3 py-2">
            @foreach ($devices as $d)
                <option value="{{ $d->id }}" @selected(old('device_id') == $d->id)>{{ $d->name }} ({{ $d->phone ?? 'belum terhubung' }}) · {{ $d->status }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Target</label>
        <textarea name="target" rows="3" required placeholder="08123456789|Budi&#10;08129876543|Sari|Jakarta&#10;120363xxxx@g.us" class="w-full rounded border border-slate-300 px-3 py-2 font-mono text-sm">{{ old('target') }}</textarea>
        <p class="text-xs text-slate-500 mt-1">Satu per baris atau dipisah koma. Format <code>nomor|nama|var1|var2</code>. ID grup WhatsApp (<code>…@g.us</code>) juga bisa.</p>
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Pesan</label>
        <x-template-picker />
        <textarea name="message" rows="5" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('message', $templateBody) }}</textarea>
        <p class="text-xs text-slate-500 mt-1">Variabel: <code>{name}</code>, <code>{var1}</code>, <code>{var2}</code>. Spintax: <code>{Halo|Hai|Pagi}</code> dipilih acak per penerima.</p>
    </div>
    <div class="grid sm:grid-cols-3 gap-4">
        <div class="sm:col-span-3">
            <label class="block text-sm font-medium mb-1">Lampiran (opsional)</label>
            <input type="file" name="file" accept="{{ \App\Support\MediaFile::acceptAttribute() }}" class="w-full rounded border border-slate-300 px-3 py-2 text-sm">
            <p class="text-xs text-slate-500 mt-1">Gambar, video, PDF, atau dokumen lain, maks 20 MB. Pesan menjadi keterangan (caption). Pilih ulang file jika form gagal dikirim.</p>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Jadwal (opsional)</label>
            <input type="datetime-local" name="schedule" value="{{ old('schedule') }}" class="w-full rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            @php([$dMin, $dMax] = \App\Services\MessageDispatcher::delayBounds())
            <label class="block text-sm font-medium mb-1">Jeda antar pesan (detik, {{ $dMin }}–{{ $dMax }})</label>
            <input name="delay" value="{{ old('delay', $dMin.'-'.$dMax) }}" placeholder="{{ $dMin }} atau {{ $dMin }}-{{ $dMax }}" class="w-full rounded border border-slate-300 px-3 py-2">
        </div>
    </div>
    <button class="rounded bg-emerald-600 px-5 py-2 text-white font-semibold" @disabled($devices->isEmpty())>Kirim</button>
    @if ($devices->isEmpty())<p class="text-sm text-amber-700">Tambahkan perangkat dulu di menu Perangkat.</p>@endif
</form>
@endsection
