@props(['active'])

@php
$classes = ($active ?? false)
    ? 'inline-flex items-center gap-2 rounded-lg bg-marque-50 px-3 py-2 text-sm font-semibold text-marque-900'
    : 'inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-marque-900';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
