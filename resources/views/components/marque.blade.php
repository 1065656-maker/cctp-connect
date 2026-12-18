@props(['clair' => false, 'compact' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <x-application-logo class="h-11 w-auto shrink-0 {{ $clair ? 'drop-shadow-[0_0_1px_rgba(255,255,255,.6)]' : '' }}" />
    <span class="leading-none">
        <span class="block text-[0.95rem] font-extrabold tracking-[0.12em] {{ $clair ? 'text-white' : 'text-marque-900' }}">CCTP&nbsp;CONNECT</span>
        @unless ($compact)
            <span class="mt-1 hidden text-[0.6rem] font-bold uppercase tracking-[0.18em] text-or-{{ $clair ? '300' : '600' }} sm:block">Compétences &amp; formation</span>
        @endunless
    </span>
</span>
