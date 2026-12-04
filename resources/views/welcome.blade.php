<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} · WhatsApp API Gateway</title>
    <x-favicon />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
    <style>
        @keyframes float { 0%,100% { transform: translateY(0) } 50% { transform: translateY(-8px) } }
        .float { animation: float 4s ease-in-out infinite }
        .float-delay { animation: float 4s ease-in-out 1.5s infinite }
        .wa-bg { background-color:#efeae2; background-image: radial-gradient(#d9d2c5 1px, transparent 1px); background-size: 14px 14px }
    </style>
</head>
<body class="bg-white text-slate-800">
@php
    $app = config('app.name');

    // [ikon lucide, judul, deskripsi, contoh pesan]
    $functions = [
        ['bell', 'Notifikasi', 'Mengirim notifikasi aktivitas secara otomatis.', 'Halo Budi, pesanan #INV-1024 sudah dikirim. Nomor resi: JNE123456.'],
        ['bot', 'Chatbot', 'Membalas pesan WhatsApp secara otomatis.', 'Terima kasih sudah menghubungi kami. Ketik 1 untuk cek pesanan, 2 untuk bicara dengan admin.'],
        ['alarm-clock', 'Reminder', 'Mengirim pesan pengingat secara otomatis.', 'Halo Sari, jangan lupa jadwal servis motor Anda besok pukul 09.00.'],
        ['receipt', 'Tagihan', 'Mengirim tagihan melalui pesan WhatsApp.', 'Tagihan bulan Desember sebesar Rp150.000 jatuh tempo 10/12. Bayar di: contoh.com/bayar'],
        ['megaphone', 'Informasi', 'Mengirim informasi terbaru secara otomatis.', 'Info: kantor kami libur tanggal 25 Desember dan buka kembali 26 Desember.'],
        ['shield-check', 'OTP', 'Mengirim kode OTP untuk keamanan.', 'Kode verifikasi Anda 482913. Jangan berikan kode ini kepada siapa pun.'],
        ['layout-grid', 'Lainnya', 'Banyak fungsi lain yang bisa dibuat dengan '.$app.'.', 'Konfirmasi donasi, pendaftaran acara, ucapan ulang tahun, dan lainnya.'],
    ];

    $advantages = [
        ['mouse-pointer-click', 'Mudah digunakan', 'Dashboard dan API-nya sederhana dan mudah dipakai.'],
        ['zap', 'Respon API cepat', 'Permintaan langsung diterima dan pesan masuk antrean pengiriman.'],
        ['activity', 'Stabil', 'Pesan dikirim lewat antrean, dan pesan gagal tidak memotong kuota.'],
        ['headphones', 'Support responsif', 'Siap membantu bila Anda mengalami kendala.'],
    ];

    // Hanya fitur yang memang tersedia di aplikasi ini.
    $features = [
        'Support' => [
            ['user', 'Personal', 'Kirim dan balas pesan ke nomor WhatsApp.'],
            ['users', 'WhatsApp Group', 'Kirim dan balas pesan ke grup WhatsApp.'],
        ],
        'Kirim Pesan' => [
            ['send', 'Single', 'Kirim pesan ke 1 nomor.'],
            ['radio-tower', 'Broadcast', 'Kirim pesan ke banyak nomor sekaligus.'],
            ['calendar-clock', 'Schedule', 'Kirim pesan terjadwal di waktu tertentu.'],
            ['braces', 'Variabel', 'Personalisasi isi pesan dengan {name}, {var1}, dan seterusnya.'],
            ['shuffle', 'Spintax', 'Variasi kata otomatis, misalnya {Halo|Hai|Selamat pagi}.'],
            ['paperclip', 'Lampiran', 'Kirim gambar, video, atau dokumen.'],
            ['file-spreadsheet', 'CSV', 'Impor kontak dari file CSV untuk dikirimi pesan.'],
            ['timer', 'Random Delay', 'Jeda acak antar pesan supaya lebih aman dari blokir.'],
            ['code', 'Simple API', 'API kirim pesan yang simpel dan mudah digunakan.'],
        ],
        'Balas Pesan' => [
            ['message-square', 'Pesan Default', 'Pesan apa pun selain kata kunci dibalas dengan pesan ini.'],
            ['key-round', 'Berdasarkan Kata Kunci', 'Balas pesan yang sama persis, mengandung, atau diawali kata tertentu.'],
            ['id-card', 'Nama', 'Balas dengan menyebut nama pengirim pesan.'],
            ['webhook', 'Webhook', 'Teruskan pesan masuk ke aplikasi Anda untuk dibalas secara dinamis.'],
        ],
        'Dashboard' => [
            ['smartphone', 'Kelola Perangkat', '1 akun bisa mengelola banyak nomor WhatsApp.'],
            ['contact', 'Simpan Kontak', 'Simpan kontak untuk dipakai kapan saja.'],
            ['folders', 'Grup Kontak', 'Kelompokkan kontak untuk pengiriman pesan.'],
            ['history', 'Riwayat Pesan', 'Lihat semua pesan yang dikirim dan diterima, bisa diekspor ke CSV.'],
            ['send-horizontal', 'Kirim Pesan', 'Kirim pesan langsung dari dashboard.'],
            ['reply', 'Autoreply', 'Buat balasan otomatis untuk pesan yang masuk.'],
            ['check-check', 'Status Pengiriman', 'Pantau status pesan: terkirim, diterima, dan dibaca.'],
        ],
    ];

    $chat = [
        ['in', 'Halo kak, pesanan saya sudah dikirim?', '09.12'],
        ['out', 'Halo Budi 👋 Pesanan #INV-1024 sudah dikirim. Resi: JNE123456', '09.12'],
        ['out', 'Tagihan Desember Rp150.000 jatuh tempo 10/12.', '09.30'],
        ['in', 'Siap, terima kasih!', '09.31'],
    ];
@endphp

{{-- Navbar tetap terlihat saat halaman di-scroll --}}
<header class="sticky top-0 z-50 bg-white/90 backdrop-blur border-b border-slate-100">
    <div class="max-w-6xl mx-auto flex items-center justify-between px-6 py-4">
        <a href="#" class="flex items-center gap-2 text-xl font-bold text-emerald-700">
            @if (\App\Support\Branding::logoUrl())
                <img src="{{ \App\Support\Branding::logoUrl() }}" alt="" class="w-9 h-9 rounded-lg object-contain">
            @else
                <span class="grid place-items-center w-9 h-9 rounded-lg bg-emerald-600 text-white"><i data-lucide="message-circle" class="w-5 h-5"></i></span>
            @endif
            {{ $app }}
        </a>
        <nav class="flex items-center gap-5 text-sm">
            <a href="#fungsi" class="hidden sm:inline py-2 hover:text-emerald-700">Fungsi</a>
            <a href="#kelebihan" class="hidden sm:inline py-2 hover:text-emerald-700">Kelebihan</a>
            <a href="#fitur" class="hidden sm:inline py-2 hover:text-emerald-700">Fitur</a>
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-white font-semibold hover:bg-emerald-700">Ke Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="py-2 hover:text-emerald-700">Masuk</a>
                <a href="{{ route('register') }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-white font-semibold hover:bg-emerald-700">Coba gratis</a>
            @endauth
        </nav>
    </div>
</header>

{{-- Hero --}}
<section class="relative overflow-hidden bg-gradient-to-br from-emerald-50 via-white to-teal-50">
    <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-emerald-200/40 blur-3xl"></div>
    <div class="absolute -bottom-32 -left-24 w-96 h-96 rounded-full bg-teal-200/40 blur-3xl"></div>

    <div class="relative max-w-6xl mx-auto px-6 py-16 md:py-24 grid md:grid-cols-2 gap-12 items-center">
        <div>
            <h1 class="text-4xl md:text-5xl font-extrabold leading-tight">Kirim notifikasi, broadcast, dan <span class="text-emerald-600">balasan otomatis</span> lewat WhatsApp</h1>
            <p class="mt-4 text-lg text-slate-600">Hubungkan nomor WhatsApp dengan scan QR, lalu kirim pesan dari aplikasi Anda lewat satu endpoint sederhana.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-6 py-3 text-white font-semibold shadow-lg shadow-emerald-600/20 hover:bg-emerald-700">
                    {{ auth()->check() ? 'Ke Dashboard' : 'Daftar sekarang' }} <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
                <a href="#fitur" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-6 py-3 font-semibold hover:border-emerald-600 hover:text-emerald-700">Lihat fitur</a>
            </div>
            <div class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-600">
                <span class="inline-flex items-center gap-1.5"><i data-lucide="qr-code" class="w-4 h-4 text-emerald-600"></i> Cukup scan QR</span>
                <span class="inline-flex items-center gap-1.5"><i data-lucide="smartphone" class="w-4 h-4 text-emerald-600"></i> Multi perangkat</span>
                <span class="inline-flex items-center gap-1.5"><i data-lucide="timer" class="w-4 h-4 text-emerald-600"></i> Jeda acak otomatis</span>
            </div>
        </div>

        {{-- Ilustrasi: ponsel dengan percakapan WhatsApp --}}
        <div class="relative mx-auto w-full max-w-sm">
            <div class="relative rounded-[2.5rem] border-[10px] border-slate-900 bg-slate-900 shadow-2xl">
                <div class="absolute top-0 left-1/2 -translate-x-1/2 w-28 h-5 bg-slate-900 rounded-b-2xl z-10"></div>
                <div class="overflow-hidden rounded-[1.8rem]">
                    <div class="flex items-center gap-3 bg-[#075e54] px-4 pt-7 pb-3 text-white">
                        <i data-lucide="chevron-left" class="w-5 h-5"></i>
                        <span class="grid place-items-center w-9 h-9 rounded-full bg-emerald-400 text-emerald-950 font-bold">{{ mb_substr($app, 0, 1) }}</span>
                        <div class="leading-tight">
                            <p class="font-semibold text-sm">{{ $app }}</p>
                            <p class="text-[11px] text-emerald-100">online</p>
                        </div>
                    </div>
                    <div class="wa-bg px-3 py-4 space-y-2 h-80">
                        @foreach ($chat as [$dir, $text, $time])
                            <div class="flex {{ $dir === 'out' ? 'justify-end' : 'justify-start' }}">
                                <div class="max-w-[80%] rounded-lg px-3 py-1.5 text-[13px] shadow-sm {{ $dir === 'out' ? 'bg-[#d9fdd3] rounded-tr-none' : 'bg-white rounded-tl-none' }}">
                                    {{ $text }}
                                    <span class="ml-2 inline-flex items-center gap-0.5 text-[10px] text-slate-500 align-bottom">{{ $time }}@if ($dir === 'out')<i data-lucide="check-check" class="w-3.5 h-3.5 text-sky-500"></i>@endif</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-2 bg-[#f0f2f5] px-3 py-2">
                        <div class="flex-1 rounded-full bg-white px-4 py-2 text-xs text-slate-400">Ketik pesan</div>
                        <span class="grid place-items-center w-9 h-9 rounded-full bg-[#00a884] text-white"><i data-lucide="send-horizontal" class="w-4 h-4"></i></span>
                    </div>
                </div>
            </div>

            <div class="float absolute -left-6 sm:-left-14 top-16 flex items-center gap-2 rounded-xl bg-white px-3 py-2 shadow-xl border border-slate-100">
                <span class="grid place-items-center w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700"><i data-lucide="radio-tower" class="w-4 h-4"></i></span>
                <div class="leading-tight"><p class="text-[11px] text-slate-500">Broadcast</p><p class="text-sm font-bold">1.250 penerima</p></div>
            </div>
            <div class="float-delay absolute -right-4 sm:-right-12 bottom-24 flex items-center gap-2 rounded-xl bg-white px-3 py-2 shadow-xl border border-slate-100">
                <span class="grid place-items-center w-8 h-8 rounded-lg bg-sky-100 text-sky-600"><i data-lucide="check-check" class="w-4 h-4"></i></span>
                <div class="leading-tight"><p class="text-[11px] text-slate-500">Status</p><p class="text-sm font-bold">Dibaca</p></div>
            </div>
            <div class="float absolute -right-2 sm:-right-8 top-4 flex items-center gap-2 rounded-xl bg-white px-3 py-2 shadow-xl border border-slate-100">
                <span class="grid place-items-center w-8 h-8 rounded-lg bg-amber-100 text-amber-600"><i data-lucide="bot" class="w-4 h-4"></i></span>
                <p class="text-sm font-bold">Autoreply aktif</p>
            </div>
        </div>
    </div>
</section>

{{-- Fungsi --}}
<section id="fungsi" class="scroll-mt-20 bg-slate-50">
    <div class="max-w-6xl mx-auto px-6 py-16">
        <h2 class="text-3xl font-bold text-center">Fungsi</h2>
        <p class="mt-2 text-center text-slate-600">WhatsApp API {{ $app }} bisa digunakan untuk:</p>
        <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($functions as [$icon, $title, $desc, $example])
                <div class="rounded-xl bg-white border p-5 flex flex-col transition hover:shadow-lg hover:-translate-y-0.5">
                    <div class="flex items-center gap-3">
                        <span class="grid place-items-center w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700"><i data-lucide="{{ $icon }}" class="w-5 h-5"></i></span>
                        <div>
                            <h3 class="font-semibold">{{ $title }}</h3>
                            <p class="text-sm text-slate-600">{{ $desc }}</p>
                        </div>
                    </div>
                    <div class="wa-bg mt-4 rounded-lg p-3 flex-1">
                        <p class="text-[11px] text-slate-500 mb-1">Contoh pesan</p>
                        <div class="ml-auto max-w-[90%] rounded-lg rounded-tr-none bg-[#d9fdd3] px-3 py-2 text-sm shadow-sm">{{ $example }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Kelebihan --}}
<section id="kelebihan" class="scroll-mt-20 max-w-6xl mx-auto px-6 py-16">
    <h2 class="text-3xl font-bold text-center">Kelebihan</h2>
    <p class="mt-2 text-center text-slate-600">Beberapa alasan memakai WhatsApp API {{ $app }}</p>
    <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @foreach ($advantages as [$icon, $title, $desc])
            <div class="rounded-xl border p-6 text-center transition hover:shadow-lg hover:border-emerald-200">
                <span class="mx-auto grid place-items-center w-14 h-14 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-500 text-white shadow-lg shadow-emerald-500/30"><i data-lucide="{{ $icon }}" class="w-7 h-7"></i></span>
                <h3 class="mt-4 font-semibold">{{ $title }}</h3>
                <p class="mt-2 text-sm text-slate-600">{{ $desc }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- Fitur --}}
<section id="fitur" class="scroll-mt-20 bg-slate-50">
    <div class="max-w-6xl mx-auto px-6 py-16">
        <h2 class="text-3xl font-bold text-center">Fitur</h2>
        <p class="mt-2 text-center text-slate-600">Fitur-fitur yang ada di {{ $app }}</p>
        <div class="mt-10 space-y-12">
            @foreach ($features as $group => $items)
                <div>
                    <h3 class="text-lg font-semibold text-emerald-700 mb-4 flex items-center gap-2"><span class="w-1.5 h-5 rounded bg-emerald-500"></span>{{ $group }}</h3>
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($items as [$icon, $title, $desc])
                            <div class="flex gap-4 rounded-xl bg-white border p-4 transition hover:shadow-md hover:border-emerald-200">
                                <span class="flex-none grid place-items-center w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600"><i data-lucide="{{ $icon }}" class="w-5 h-5"></i></span>
                                <div>
                                    <p class="font-semibold">{{ $title }}</p>
                                    <p class="mt-0.5 text-sm text-slate-600">{{ $desc }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Dokumentasi --}}
<section class="max-w-6xl mx-auto px-6 py-16 grid md:grid-cols-2 gap-10 items-center">
    <div>
        <h2 class="text-3xl font-bold">Dokumentasi</h2>
        <div class="mt-6 space-y-5">
            <div class="flex gap-4">
                <span class="flex-none grid place-items-center w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600"><i data-lucide="file-code" class="w-5 h-5"></i></span>
                <div><p class="font-semibold">Simple</p><p class="text-sm text-slate-600">Dokumentasi yang simpel dan langsung ke implementasinya.</p></div>
            </div>
            <div class="flex gap-4">
                <span class="flex-none grid place-items-center w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600"><i data-lucide="book-open" class="w-5 h-5"></i></span>
                <div><p class="font-semibold">Mudah digunakan</p><p class="text-sm text-slate-600">Mudah dimengerti, lengkap dengan contoh penggunaannya.</p></div>
            </div>
        </div>
    </div>
    {{-- Ilustrasi alur: aplikasi Anda → gateway → WhatsApp pelanggan --}}
    <div class="relative rounded-2xl bg-gradient-to-br from-emerald-50 to-teal-50 border border-emerald-100 p-6 sm:p-8 overflow-hidden">
        <div class="absolute -top-16 -right-16 w-56 h-56 rounded-full bg-emerald-200/40 blur-3xl"></div>
        <div class="relative space-y-3">
            @foreach ([
                ['monitor-smartphone', 'Aplikasi Anda', 'Toko online, sistem kasir, donasi, sekolah…', 'bg-white text-slate-700'],
                ['server', $app, 'Antrean, jeda acak, kuota, laporan', 'bg-emerald-600 text-white'],
                ['message-circle', 'WhatsApp pelanggan', 'Pesan diterima dan dibaca', 'bg-white text-slate-700'],
            ] as $i => [$icon, $title, $desc, $style])
                @if ($i > 0)
                    <div class="flex justify-center text-emerald-500"><i data-lucide="arrow-down" class="w-5 h-5 animate-bounce"></i></div>
                @endif
                <div class="flex items-center gap-4 rounded-xl {{ $style }} p-4 shadow-md">
                    <span class="flex-none grid place-items-center w-12 h-12 rounded-xl {{ $i === 1 ? 'bg-white/20' : 'bg-emerald-100 text-emerald-700' }}"><i data-lucide="{{ $icon }}" class="w-6 h-6"></i></span>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold">{{ $title }}</p>
                        <p class="text-sm {{ $i === 1 ? 'text-emerald-50' : 'text-slate-500' }}">{{ $desc }}</p>
                    </div>
                    @if ($i === 2)
                        <i data-lucide="check-check" class="w-5 h-5 text-sky-500"></i>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="bg-gradient-to-r from-emerald-600 to-teal-600 text-white">
    <div class="max-w-6xl mx-auto px-6 py-14 text-center">
        <h2 class="text-3xl font-bold">Mulai kirim pesan WhatsApp otomatis</h2>
        <p class="mt-2 text-emerald-50">Daftar, scan QR, dan kirim pesan pertama Anda dalam hitungan menit.</p>
        <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="mt-6 inline-flex items-center gap-2 rounded-lg bg-white px-6 py-3 text-emerald-700 font-semibold shadow-lg hover:bg-emerald-50">
            {{ auth()->check() ? 'Ke Dashboard' : 'Daftar sekarang' }} <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </a>
    </div>
</section>

<footer class="text-center text-xs text-slate-400 py-6">Menggunakan WhatsApp Web secara unofficial. Hindari spam agar nomor tidak diblokir.</footer>

<script>lucide.createIcons();</script>
</body>
</html>
