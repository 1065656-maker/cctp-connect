<x-guest-layout>
    <x-slot name="titre">Mot de passe oublié</x-slot>

    <h1 class="text-3xl font-extrabold tracking-tight">Mot de passe oublié ?</h1>
    <p class="mt-2 text-sm text-slate-500">Indiquez votre adresse email : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="email" value="Adresse email" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <x-primary-button class="btn-lg w-full">Recevoir le lien</x-primary-button>
    </form>

    <p class="mt-8 border-t border-slate-100 pt-6 text-center text-sm text-slate-500">
        <a href="{{ route('login') }}" class="lien">Revenir à la connexion</a>
    </p>
</x-guest-layout>
