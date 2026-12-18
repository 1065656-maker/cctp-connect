<x-guest-layout>
    <x-slot name="titre">Connexion</x-slot>

    <h1 class="text-3xl font-extrabold tracking-tight">Bon retour parmi nous</h1>
    <p class="mt-2 text-sm text-slate-500">Connectez-vous pour suivre vos candidatures et vos formations.</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Adresse email" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="vous@exemple.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Mot de passe" />
                @if (Route::has('password.request'))
                    <a class="text-sm font-semibold text-marque-700 hover:text-marque-950" href="{{ route('password.request') }}">Mot de passe oublié ?</a>
                @endif
            </div>
            <x-champ-mot-de-passe id="password" autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="flex items-center gap-2.5 text-sm text-slate-600">
            <input id="remember_me" type="checkbox" name="remember">
            Rester connecté sur cet appareil
        </label>

        <x-primary-button class="btn-lg w-full">Se connecter</x-primary-button>
    </form>

    <p class="mt-8 border-t border-slate-100 pt-6 text-center text-sm text-slate-500">
        Pas encore de compte ? <a href="{{ route('register') }}" class="lien">Créer un compte</a>
    </p>
</x-guest-layout>
