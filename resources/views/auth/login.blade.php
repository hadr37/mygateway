@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<form method="POST" action="{{ route('login') }}" class="space-y-4">
    @csrf
    <div>
        <label class="block text-sm font-medium mb-1">Email</label>
        <input name="email" type="email" value="{{ old('email') }}" required autofocus class="w-full rounded border-slate-300 border px-3 py-2">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Password</label>
        <input name="password" type="password" required class="w-full rounded border-slate-300 border px-3 py-2">
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> Ingat saya</label>
    <button class="w-full rounded bg-emerald-600 py-2 font-semibold text-white hover:bg-emerald-700">Masuk</button>
    <p class="text-center text-sm">Belum punya akun? <a href="{{ route('register') }}" class="text-emerald-700 underline">Daftar</a></p>
</form>
@endsection
