@extends('layouts.app')
@section('title', 'Template Pesan')
@section('content')
<div class="rounded-lg bg-white border p-5 space-y-4">
    <div>
        <h2 class="font-semibold">Cara membuat pesan</h2>
        <p class="text-sm text-slate-600 mt-1">Satu pesan bisa otomatis berbeda untuk setiap penerima. Cukup tulis kode di dalam kurung kurawal <code class="bg-slate-100 px-1">{ }</code>, lalu sistem menggantinya saat pesan dikirim.</p>
    </div>

    <div class="grid gap-3 md:grid-cols-3 text-sm">
        <div class="rounded border border-emerald-100 bg-emerald-50/50 p-4 space-y-2">
            <p class="font-semibold text-emerald-800">1. Nama penerima: <code class="bg-white px-1">{name}</code></p>
            <p class="text-slate-700">Diganti dengan nama penerima, diambil dari menu Kontak atau dari kolom target.</p>
            <p class="text-slate-600">Tulis: <code class="bg-white px-1">Halo {name}</code><br>Hasil: <em>Halo Budi</em></p>
        </div>
        <div class="rounded border border-emerald-100 bg-emerald-50/50 p-4 space-y-2">
            <p class="font-semibold text-emerald-800">2. Data tambahan: <code class="bg-white px-1">{var1}</code> <code class="bg-white px-1">{var2}</code> …</p>
            <p class="text-slate-700">Untuk data yang berbeda tiap orang, misalnya nomor pesanan, tagihan, atau resi. Isinya dari kolom variabel di Kontak, atau dari target.</p>
            <p class="text-slate-600">Tulis: <code class="bg-white px-1">Pesanan {var1}</code><br>Hasil: <em>Pesanan INV-0012</em></p>
        </div>
        <div class="rounded border border-emerald-100 bg-emerald-50/50 p-4 space-y-2">
            <p class="font-semibold text-emerald-800">3. Kata acak: <code class="bg-white px-1">{Halo|Hai|Pagi}</code></p>
            <p class="text-slate-700">Pisahkan pilihan kata dengan <code class="bg-white px-1">|</code>. Setiap penerima mendapat salah satunya secara acak, jadi pesan tidak sama persis dan lebih aman dari blokir.</p>
            <p class="text-slate-600">Tulis: <code class="bg-white px-1">{Halo|Hai} {name}</code><br>Hasil: <em>Hai Budi</em> atau <em>Halo Budi</em></p>
        </div>
    </div>

    <div class="grid gap-3 md:grid-cols-2 text-sm">
        <div class="rounded border p-4 space-y-2">
            <p class="font-semibold">Mengisi nama dan variabel di kolom target</p>
            <p class="text-slate-700">Di Kirim Pesan atau Broadcast (ketik manual), tulis satu penerima per baris dengan format:</p>
            <pre class="rounded bg-slate-900 text-emerald-100 p-3 text-xs overflow-x-auto">nomor|nama|var1|var2|var3
08123456789|Budi|INV-0012|JNE
08129876543|Sari|INV-0013|J&amp;T</pre>
            <p class="text-slate-600">Kalau memakai grup kontak, nama dan variabel diambil dari data kontak, jadi tidak perlu ditulis lagi.</p>
        </div>
        <div class="rounded border p-4 space-y-2">
            <p class="font-semibold">Format teks WhatsApp</p>
            <table class="w-full">
                <tr><td class="py-1 pr-3"><code class="bg-slate-100 px-1">*tebal*</code></td><td class="py-1"><strong>tebal</strong></td></tr>
                <tr><td class="py-1 pr-3"><code class="bg-slate-100 px-1">_miring_</code></td><td class="py-1"><em>miring</em></td></tr>
                <tr><td class="py-1 pr-3"><code class="bg-slate-100 px-1">~coret~</code></td><td class="py-1"><s>coret</s></td></tr>
                <tr><td class="py-1 pr-3"><code class="bg-slate-100 px-1">```kode```</code></td><td class="py-1 font-mono">kode</td></tr>
            </table>
            <p class="text-slate-600">Baris kosong (Enter dua kali) membuat pesan lebih mudah dibaca.</p>
        </div>
    </div>

    <div class="rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 space-y-1">
        <p class="font-semibold">Hal yang sering keliru</p>
        <ul class="list-disc pl-5 space-y-1">
            <li>Kalau nama penerima kosong, <code>{name}</code> diganti teks kosong, jadi hasilnya <em>"Halo , …"</em>. Pastikan nama terisi, atau jangan pakai <code>{name}</code>.</li>
            <li>Penulisan harus persis: huruf kecil tanpa spasi, yaitu <code>{name}</code> dan <code>{var1}</code>, bukan <code>{Name}</code> atau <code>{ var1 }</code>.</li>
            <li>Kata acak harus memakai <code>|</code> di dalam kurung. <code>{Halo}</code> tanpa <code>|</code> tidak diubah dan tampil apa adanya.</li>
        </ul>
    </div>
</div>

<div class="space-y-3">
    <div>
        <h2 class="font-semibold">Template siap pakai</h2>
        <p class="text-sm text-slate-600">Klik <strong>Pakai</strong> untuk membuka form dengan pesan yang sudah terisi, lalu ubah sesuai kebutuhan.</p>
    </div>
    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($templates as $t)
            <div class="rounded-lg bg-white border p-5 space-y-3 flex flex-col" x-data="{ copied: false }">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ $t['title'] }}</p>
                        <span class="text-xs rounded bg-slate-100 px-2 py-0.5 text-slate-600">{{ $t['category'] }}</span>
                    </div>
                    <button type="button" class="text-xs text-emerald-700 hover:underline"
                        @click="navigator.clipboard.writeText(@js($t['body'])); copied = true; setTimeout(() => copied = false, 2000)"
                        x-text="copied ? 'Tersalin ✓' : 'Salin'">Salin</button>
                </div>
                <pre class="whitespace-pre-wrap break-words rounded bg-slate-50 border p-3 text-sm font-sans">{{ $t['body'] }}</pre>
                <div class="text-sm">
                    <p class="text-xs font-medium text-slate-500 mb-1">Contoh hasil (salah satu variasi)</p>
                    <div class="whitespace-pre-wrap break-words rounded bg-emerald-50 border border-emerald-100 p-3">{{ \App\Support\MessageTemplate::render($t['body'], $t['sample']['name'], $t['sample']['vars']) }}</div>
                </div>
                @if ($t['variables'])
                    <div class="text-xs text-slate-600 space-y-1">
                        <p>Isi variabel: @foreach ($t['variables'] as $var => $label)<code class="bg-slate-100 px-1">{{ '{'.$var.'}' }}</code> = {{ $label }}@if (! $loop->last), @endif @endforeach</p>
                        <p>Contoh baris target: <code class="bg-slate-100 px-1 break-all">08123456789|{{ $t['sample']['name'] ?: 'Nama' }}|{{ implode('|', $t['sample']['vars']) }}</code></p>
                    </div>
                @endif
                <div class="mt-auto flex gap-2 pt-1">
                    <a href="{{ route('messages.compose', ['template' => $t['slug']]) }}" class="rounded bg-emerald-600 px-3 py-1.5 text-sm text-white font-semibold">Pakai di Kirim Pesan</a>
                    <a href="{{ route('broadcasts.create', ['template' => $t['slug']]) }}" class="rounded border border-emerald-600 px-3 py-1.5 text-sm text-emerald-700 font-semibold">Pakai di Broadcast</a>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
