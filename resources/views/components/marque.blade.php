@props(['clair' => false, 'compact' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <x-application-logo class="h-9 w-9 shrink-0 {{ $clair ? 'ring-1 ring-white/15 rounded-[10px]' : '' }}" />
    <span class="leading-none">
        <span class="block text-[0.95rem] font-extrabold tracking-[0.12em] {{ $clair ? 'text-white' : 'text-marque-900' }}">CCTP&nbsp;CONNECT</span>
        @unless ($compact)
            <span class="mt-1 hidden text-[0.6rem] font-bold uppercase tracking-[0.18em] text-or-{{ $clair ? '300' : '600' }} sm:block">Compétences &amp; formation</span>
        @endunless
    </span>
</span>
