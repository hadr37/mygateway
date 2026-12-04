@extends('layouts.guest')
@section('title', 'Daftar')
@section('content')
<form method="POST" action="{{ route('register') }}" class="space-y-4">
    @csrf
    <div>
        <label class="block text-sm font-medium mb-1">Nama</label>
        <input name="name" value="{{ old('name') }}" required class="w-full rounded border-slate-300 border px-3 py-2">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Email</label>
        <input name="email" type="email" value="{{ old('email') }}" required class="w-full rounded border-slate-300 border px-3 py-2">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Password (min. 8 karakter)</label>
        <input name="password" type="password" required class="w-full rounded border-slate-300 border px-3 py-2">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Ulangi password</label>
        <input name="password_confirmation" type="password" required class="w-full rounded border-slate-300 border px-3 py-2">
    </div>
    <button class="w-full rounded bg-emerald-600 py-2 font-semibold text-white hover:bg-emerald-700">Daftar & coba gratis</button>
    <p class="text-center text-sm">Sudah punya akun? <a href="{{ route('login') }}" class="text-emerald-700 underline">Masuk</a></p>
</form>
@endsection
