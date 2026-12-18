@props(['active'])

@php
$classes = ($active ?? false)
    ? 'flex w-full items-center gap-3 rounded-lg bg-marque-50 px-3 py-2.5 text-start text-base font-semibold text-marque-900'
    : 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-start text-base font-semibold text-slate-600 hover:bg-slate-100 hover:text-marque-900';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
