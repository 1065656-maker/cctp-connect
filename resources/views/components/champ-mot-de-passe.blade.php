{{-- Champ mot de passe avec bouton « Afficher » : évite les fautes de frappe, surtout sur mobile --}}
@props(['id', 'name' => null, 'autocomplete' => 'current-password', 'required' => true])

<div x-data="{ visible: false }" class="relative mt-1.5">
    <input id="{{ $id }}" name="{{ $name ?? $id }}" :type="visible ? 'text' : 'password'" type="password"
           autocomplete="{{ $autocomplete }}" @if ($required) required @endif
           {{ $attributes->merge(['class' => 'block w-full rounded-lg border-slate-300 pr-12 shadow-sm']) }}>
    <button type="button" @click="visible = !visible" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-slate-400 hover:text-marque-800"
            :aria-label="visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'" aria-label="Afficher le mot de passe" :aria-pressed="visible.toString()">
        <x-icone nom="oeil" x-show="!visible" class="h-5 w-5" />
        <x-icone nom="oeil-barre" x-show="visible" x-cloak class="h-5 w-5" />
    </button>
</div>
