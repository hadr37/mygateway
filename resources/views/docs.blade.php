@extends('layouts.app')
@section('title', 'Dokumentasi API')
@section('content')
@php
    $base = url('/api');
    $token = $device ? 'TOKEN_PERANGKAT_ANDA' : 'TOKEN';
    [$delayMin, $delayMax] = \App\Services\MessageDispatcher::delayBounds();
    $endpoints = [
        ['POST', '/send', 'Kirim pesan teks atau media ke satu/banyak target.', [
            ['target', 'wajib', 'Nomor, dipisah koma. Format <code>nomor|nama|var1|var2</code>. ID grup <code>…@g.us</code> didukung.'],
            ['message', 'wajib jika tanpa url/file', 'Teks. Mendukung <code>{name}</code>, <code>{var1}</code>…, dan spintax <code>{a|b}</code>.'],
            ['url', 'opsional', 'URL publik gambar/video/dokumen. Pesan jadi caption.'],
            ['file', 'opsional', 'Upload file (multipart) sebagai ganti url, maks 20MB.'],
            ['filename', 'opsional', 'Nama file untuk dokumen.'],
            ['schedule', 'opsional', 'Unix timestamp (detik) waktu kirim.'],
            ['delay', 'opsional', 'Jeda antar target dalam detik, mis. <code>'.$delayMin.'</code> atau <code>'.$delayMin.'-'.$delayMax.'</code> (acak). Selalu aktif: bila kosong dipakai <code>'.$delayMin.'-'.$delayMax.'</code>, dan nilai dibatasi '.$delayMin.'–'.$delayMax.' detik.'],
            ['countryCode', 'opsional', 'Kode negara pengganti awalan 0. Default <code>'.e(config('gowa.default_country_code')).'</code>; <code>0</code> untuk mematikan.'],
        ], '{"status":true,"detail":"success! message in queue","id":[101,102],"process":"pending","target":["628123456789","628129876543"],"invalid":[],"quota":998}'],
        ['POST', '/validate', 'Cek apakah nomor terdaftar di WhatsApp (maks 100).', [
            ['target', 'wajib', 'Nomor, dipisah koma.'],
            ['countryCode', 'opsional', 'Sama seperti /send.'],
        ], '{"status":true,"registered":["628123456789"],"not_registered":["628000000000"]}'],
        ['POST', '/status', 'Status satu pesan.', [
            ['id', 'wajib', 'ID dari respons /send.'],
        ], '{"status":true,"id":101,"target":"628123456789","message_status":"read","reason":null,"sent_at":"…","delivered_at":"…","read_at":"…"}'],
        ['POST', '/device', 'Info perangkat, kuota, dan paket.', [], '{"status":true,"device":"628111","name":"CS Toko","device_status":"connect","quota":998,"package":"Lite","expired":"2027-01-02","messages":42}'],
        ['POST', '/get-whatsapp-group', 'Daftar grup WhatsApp yang diikuti perangkat.', [], '{"status":true,"data":[{"id":"120363xxx@g.us","name":"Tim Sales","participants":12}]}'],
        ['POST', '/qr', 'Ambil QR (data URI PNG) untuk menghubungkan perangkat.', [], '{"status":true,"url":"data:image/png;base64,…","duration":30}'],
        ['POST', '/disconnect', 'Logout perangkat dari WhatsApp.', [], '{"status":true,"detail":"device disconnected"}'],
    ];
@endphp

<div class="rounded-lg bg-white border p-5 space-y-2">
    <p>Base URL: <code class="bg-slate-100 px-1">{{ $base }}</code></p>
    <p>Autentikasi: header <code class="bg-slate-100 px-1">Authorization: {{ $token }}</code> (token ada di halaman perangkat). Parameter boleh dikirim sebagai form-data, x-www-form-urlencoded, atau JSON.</p>
    <p>Respons gagal: <code class="bg-slate-100 px-1">{"status":false,"reason":"…"}</code>. Batas 120 request/menit per perangkat. Kuota berkurang hanya untuk pesan yang berhasil terkirim.</p>
</div>

@foreach ($endpoints as [$method, $path, $desc, $params, $example])
    <div class="rounded-lg bg-white border p-5 space-y-3">
        <h2 class="font-semibold"><span class="rounded bg-emerald-100 text-emerald-800 px-2 py-0.5 text-xs mr-2">{{ $method }}</span>{{ $base.$path }}</h2>
        <p class="text-sm text-slate-600">{{ $desc }}</p>
        @if ($params)
            <table class="text-sm w-full">
                @foreach ($params as [$name, $req, $info])
                    <tr class="border-t"><td class="py-1.5 pr-3 font-mono">{{ $name }}</td><td class="py-1.5 pr-3 text-slate-500 whitespace-nowrap">{{ $req }}</td><td class="py-1.5">{!! $info !!}</td></tr>
                @endforeach
            </table>
        @endif
        <pre class="rounded bg-slate-900 text-emerald-200 p-3 text-xs overflow-x-auto">curl -X {{ $method }} {{ $base.$path }} \
  -H "Authorization: {{ $token }}"@if ($path === '/send') \
  -d "target=08123456789|Budi,08129876543|Sari" \
  -d "message=Halo {name}, pesanan Anda sudah dikirim." \
  -d "delay=5-10"@elseif ($path === '/validate') \
  -d "target=08123456789,08000000000"@elseif ($path === '/status') \
  -d "id=101"@endif</pre>
        <pre class="rounded bg-slate-100 p-3 text-xs overflow-x-auto">{{ $example }}</pre>
    </div>
@endforeach

<div class="rounded-lg bg-white border p-5 space-y-3">
    <h2 class="font-semibold">Webhook</h2>
    <p class="text-sm text-slate-600">Isi Webhook URL di pengaturan perangkat. Server mengirim POST JSON dengan header <code>X-Gateway-Signature: sha256=&lt;HMAC-SHA256(body, token perangkat)&gt;</code>.</p>
    <p class="text-sm font-medium">Pesan masuk</p>
    <pre class="rounded bg-slate-100 p-3 text-xs overflow-x-auto">{"event":"message","device":"628111","sender":"628123456789","member":null,"name":"Budi","message":"halo","is_group":false,"id":"3EB0…","quoted":null,"timestamp":"2026-12-03T10:00:00Z","raw":{…}}</pre>
    <p class="text-sm font-medium">Status pesan keluar</p>
    <pre class="rounded bg-slate-100 p-3 text-xs overflow-x-auto">{"event":"status","device":"628111","id":101,"wa_id":"3EB0…","target":"628123456789","status":"read"}</pre>
    <p class="text-sm font-medium">Verifikasi (PHP)</p>
    <pre class="rounded bg-slate-900 text-emerald-200 p-3 text-xs overflow-x-auto">$body = file_get_contents('php://input');
$ok = hash_equals('sha256='.hash_hmac('sha256', $body, 'TOKEN_PERANGKAT'), $_SERVER['HTTP_X_GATEWAY_SIGNATURE'] ?? '');</pre>
</div>
@endsection
