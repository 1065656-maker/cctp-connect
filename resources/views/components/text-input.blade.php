@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-slate-300 shadow-sm disabled:bg-slate-100 disabled:text-slate-500']) }}>
