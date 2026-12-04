@extends('layouts.app')
@section('title', 'Tips Anti-Blokir')
@section('content')
@php
    $triggers = [
        ['Banyak penerima menekan "Laporkan" atau "Blokir"', 'Ini faktor nomor satu. Beberapa laporan dalam waktu singkat sudah bisa membuat nomor diblokir.'],
        ['Mengirim ke nomor yang tidak menyimpan kontak Anda dan tidak pernah membalas', 'Misalnya broadcast ke daftar nomor hasil beli atau hasil scraping.'],
        ['Nomor baru langsung mengirim banyak pesan', 'Nomor yang umurnya kurang dari 1–2 minggu paling rawan.'],
        ['Isi pesan sama persis ke banyak orang', 'Apalagi kalau berisi link.'],
        ['Kirim terlalu cepat', 'Misalnya puluhan pesan per menit tanpa jeda.'],
        ['Lonjakan mendadak', 'Misalnya biasanya 10 pesan per hari, lalu tiba-tiba 500.'],
        ['Memasukkan banyak orang ke grup tanpa izin', ''],
    ];
    $volumes = [
        ['Nomor baru (minggu pertama)', '20–50 pesan', 'Sebaiknya ke orang yang membalas'],
        ['Umur 1–4 minggu, sudah dipanaskan bertahap', '100–200 pesan', 'Naikkan sedikit demi sedikit'],
        ['Nomor lama (berbulan-bulan, aktif normal)', 'Beberapa ratus pesan', 'Tetap pakai jeda acak'],
    ];
    $tips = [
        ['Pakai nomor khusus', 'Jangan pakai nomor pribadi. Kalau diblokir, semua chat di nomor itu ikut hilang. Lebih baik pakai nomor yang sudah lama aktif.'],
        ['Lengkapi profil', 'Pasang foto profil dan nama yang jelas (lebih baik pakai WhatsApp Business), supaya penerima tahu siapa pengirimnya dan tidak mengira spam.'],
        ['Kirim hanya ke yang mau menerima', 'Kirim ke orang yang memberikan nomornya sendiri, misalnya pelanggan atau pendaftar. Jangan pakai daftar nomor hasil beli.'],
        ['Variasikan isi pesan', 'Gunakan nama penerima <code class="bg-slate-100 px-1">{name}</code> dan spintax, misalnya <code class="bg-slate-100 px-1">{Halo|Hai|Selamat pagi} {name}</code>, supaya isi pesan tidak sama persis.'],
        ['Panaskan nomor baru', 'Pakai 1–2 minggu untuk chat biasa dulu, lalu naikkan jumlah pesan secara bertahap.'],
        ['Ajak penerima membalas', 'Misalnya: <em>"Balas OK bila pesan ini sudah diterima."</em> Percakapan dua arah membuat nomor terlihat sehat.'],
        ['Hati-hati dengan link', 'Batasi link di pesan pertama ke orang baru. Kirim link setelah penerima membalas.'],
        ['Sediakan cara berhenti', 'Tulis misalnya <em>"Balas STOP untuk berhenti menerima pesan."</em> Orang yang tidak mau menerima lebih baik berhenti daripada menekan "Laporkan".'],
    ];
@endphp

<div class="rounded-lg border border-amber-200 bg-amber-50 px-5 py-4 text-amber-900 text-sm space-y-1">
    <p class="font-semibold">Penting dibaca sebelum mengirim banyak pesan</p>
    <p>WhatsApp tidak pernah mengumumkan batas pasti. Sistem anti-spam mereka menilai <strong>perilaku</strong> nomor, bukan hanya jumlah pesan. Angka di halaman ini adalah perkiraan dari pengalaman pengguna, bukan aturan resmi atau jaminan.</p>
</div>

<div class="rounded-lg bg-white border p-5 space-y-3">
    <h2 class="font-semibold">Kapan biasanya nomor diblokir</h2>
    <p class="text-sm text-slate-600">Pemicu paling kuat, kira-kira diurutkan dari yang paling berbahaya:</p>
    <ol class="space-y-2 text-sm">
        @foreach ($triggers as $i => [$title, $desc])
            <li class="flex gap-3">
                <span class="flex-none w-6 h-6 rounded-full bg-red-100 text-red-700 text-xs font-semibold flex items-center justify-center">{{ $i + 1 }}</span>
                <span><strong>{{ $title }}.</strong> {{ $desc }}</span>
            </li>
        @endforeach
    </ol>
</div>

<div class="rounded-lg bg-white border p-5 space-y-3">
    <h2 class="font-semibold">Perkiraan volume yang relatif aman</h2>
    <div class="overflow-x-auto">
        <table class="text-sm w-full">
            <thead>
                <tr class="text-left text-slate-500">
                    <th class="py-2 pr-4 font-medium">Kondisi nomor</th>
                    <th class="py-2 pr-4 font-medium">Perkiraan aman per hari</th>
                    <th class="py-2 font-medium">Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($volumes as [$cond, $amount, $note])
                    <tr class="border-t">
                        <td class="py-2 pr-4">{{ $cond }}</td>
                        <td class="py-2 pr-4 font-semibold text-emerald-700 whitespace-nowrap">{{ $amount }}</td>
                        <td class="py-2 text-slate-600">{{ $note }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="text-sm text-slate-600">Angka ini bukan jaminan. 50 pesan spam yang banyak dilaporkan bisa langsung membuat nomor diblokir. Sebaliknya, 500 pesan ke orang yang memang menunggu pesannya bisa tetap aman.</p>
</div>

<div class="rounded-lg bg-white border p-5 space-y-3">
    <h2 class="font-semibold">Tips supaya nomor tetap aman</h2>
    <div class="grid gap-3 md:grid-cols-2">
        @foreach ($tips as [$title, $desc])
            <div class="rounded border border-emerald-100 bg-emerald-50/50 p-4 text-sm">
                <p class="font-semibold text-emerald-800">{{ $title }}</p>
                <p class="mt-1 text-slate-700">{!! $desc !!}</p>
            </div>
        @endforeach
    </div>
</div>

<div class="rounded-lg bg-white border p-5 text-sm text-slate-600">
    <p><strong>Kalau nomor terlanjur diblokir:</strong> ajukan banding lewat aplikasi WhatsApp di HP (muncul tombol "Minta peninjauan" saat membuka aplikasi). Kadang nomor bisa aktif lagi, kadang diblokir permanen.</p>
</div>
@endsection
