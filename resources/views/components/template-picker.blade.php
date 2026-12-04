{{-- Fills the form's message textarea with a ready-made template. --}}
@props(['field' => 'message'])
@php $templates = \App\Support\TemplateLibrary::all(); @endphp
<div class="flex flex-wrap items-center gap-3 text-sm mb-1" x-data="{ bodies: @js(collect($templates)->pluck('body', 'slug')) }">
    <select class="rounded border border-slate-300 px-2 py-1"
        @change="const box = $el.form.elements[@js($field)]; const body = bodies[$event.target.value];
            if (body && (box.value.trim() === '' || confirm('Ganti isi pesan dengan template ini?'))) { box.value = body; box.focus(); }
            $event.target.value = '';">
        <option value="">Pakai template…</option>
        @foreach ($templates as $t)
            <option value="{{ $t['slug'] }}">{{ $t['title'] }}</option>
        @endforeach
    </select>
    <a href="{{ route('templates') }}" target="_blank" class="text-emerald-700 hover:underline">Panduan &amp; contoh template ↗</a>
</div>
