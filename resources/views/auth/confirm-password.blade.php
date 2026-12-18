<x-guest-layout>
    <x-slot name="titre">Confirmer le mot de passe</x-slot>

    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-marque-50 text-marque-800"><x-icone nom="bouclier" class="h-7 w-7" /></span>
    <h1 class="mt-6 text-3xl font-extrabold tracking-tight">Zone sécurisée</h1>
    <p class="mt-3 text-sm text-slate-500">Confirmez votre mot de passe pour continuer.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="password" value="Mot de passe" />
            <x-champ-mot-de-passe id="password" autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <x-primary-button class="btn-lg w-full">Confirmer</x-primary-button>
    </form>
</x-guest-layout>
