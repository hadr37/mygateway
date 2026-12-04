<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <x-favicon />
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
@php
    $nav = [
        ['dashboard', 'Dashboard', 'dashboard'],
        ['devices.index', 'Perangkat', 'devices.*'],
        ['messages.compose', 'Kirim Pesan', 'messages.compose'],
        ['broadcasts.index', 'Broadcast', 'broadcasts.*'],
        ['templates', 'Template Pesan', 'templates'],
        ['contacts.index', 'Kontak', 'contacts.*'],
        ['autoreplies.index', 'Autoreply', 'autoreplies.*'],
        ['messages.index', 'Laporan', 'messages.index'],
        ['tips', 'Tips Anti-Blokir', 'tips'],
        ['packages', 'Paket', 'packages'],
    ];
    $u = auth()->user();
@endphp
{{-- Di layar lebar, sidebar dan isi halaman punya scroll masing-masing. --}}
<div class="min-h-screen md:flex md:h-screen md:overflow-hidden" x-data="{ open: false }">
    <aside class="md:w-60 md:flex-none bg-emerald-800 text-emerald-50 md:h-screen md:overflow-y-auto">
        <div class="flex items-center justify-between px-5 py-4">
            <div class="flex items-baseline gap-2">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 self-center text-lg font-bold">
                    @if (\App\Support\Branding::logoUrl())<img src="{{ \App\Support\Branding::logoUrl() }}" alt="" class="w-8 h-8 rounded object-contain bg-white">@endif
                    {{ config('app.name') }}
                </a>
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="text-xs text-emerald-200 hover:text-white hover:underline">Kunjungi situs ↗</a>
            </div>
            <button class="md:hidden" @click="open = !open">☰</button>
        </div>
        <nav class="px-3 pb-4 space-y-1 md:block" :class="open ? 'block' : 'hidden'">
            @foreach ($nav as [$route, $label, $pattern])
                <a href="{{ route($route) }}" class="block rounded px-3 py-2 text-sm {{ request()->routeIs($pattern) ? 'bg-emerald-950/40 font-semibold' : 'hover:bg-emerald-700' }}">{{ $label }}</a>
            @endforeach
            @if ($u->isAdmin())
                <div class="pt-3 pb-1 px-3 text-xs uppercase tracking-wide text-emerald-300">Admin</div>
                <a href="{{ route('admin.users.index') }}" class="block rounded px-3 py-2 text-sm {{ request()->routeIs('admin.users.*') ? 'bg-emerald-950/40 font-semibold' : 'hover:bg-emerald-700' }}">Pengguna</a>
                <a href="{{ route('admin.packages.index') }}" class="block rounded px-3 py-2 text-sm {{ request()->routeIs('admin.packages.*') ? 'bg-emerald-950/40 font-semibold' : 'hover:bg-emerald-700' }}">Kelola Paket</a>
                <a href="{{ route('admin.settings.index') }}" class="block rounded px-3 py-2 text-sm {{ request()->routeIs('admin.settings.*') ? 'bg-emerald-950/40 font-semibold' : 'hover:bg-emerald-700' }}">Pengaturan</a>
            @endif
        </nav>
    </aside>

    <div class="flex-1 min-w-0 md:h-screen md:overflow-y-auto">
        <header class="sticky top-0 z-20 bg-white border-b px-6 py-3 flex items-center justify-between">
            <h1 class="font-semibold">@yield('title', 'Dashboard')</h1>
            <div class="flex items-center gap-4 text-sm">
                <span class="hidden sm:inline text-slate-500">
                    @if ($u->isAdmin()) Admin · kuota tak terbatas
                    @else {{ $u->package?->name ?? 'Tanpa paket' }} · kuota {{ number_format($u->quota) }}
                    @endif
                </span>
                <span>{{ $u->name }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-red-600 hover:underline">Keluar</button></form>
            </div>
        </header>

        <main class="p-6 space-y-4">
            @if (session('success'))
                <div class="rounded border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-red-800">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                    <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            @if (! $u->isAdmin() && $u->packageExpired())
                <div class="rounded border border-amber-200 bg-amber-50 px-4 py-3 text-amber-800">Paket Anda sudah berakhir. Pesan tidak akan terkirim sampai paket diperpanjang. <a class="underline" href="{{ route('packages') }}">Lihat paket</a></div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
