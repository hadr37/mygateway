@props(['value'])
@php
    $colors = [
        'connected' => 'bg-emerald-100 text-emerald-800',
        'disconnected' => 'bg-slate-200 text-slate-700',
        'pending' => 'bg-amber-100 text-amber-800',
        'processing' => 'bg-sky-100 text-sky-800',
        'running' => 'bg-sky-100 text-sky-800',
        'sent' => 'bg-emerald-100 text-emerald-800',
        'delivered' => 'bg-emerald-200 text-emerald-900',
        'read' => 'bg-blue-100 text-blue-800',
        'received' => 'bg-violet-100 text-violet-800',
        'done' => 'bg-emerald-100 text-emerald-800',
        'failed' => 'bg-red-100 text-red-800',
        'cancelled' => 'bg-slate-200 text-slate-600',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-block rounded px-2 py-0.5 text-xs font-medium '.($colors[$value] ?? 'bg-slate-100 text-slate-700')]) }}>{{ $value }}</span>
