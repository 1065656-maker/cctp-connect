<x-guest-layout>
    <x-slot name="titre">Créer un compte</x-slot>

    <h1 class="text-3xl font-extrabold tracking-tight">Créer votre compte</h1>
    <p class="mt-2 text-sm text-slate-500">Un seul compte pour candidater, suivre vos dossiers et accéder à vos formations.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
        @csrf

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="prenom" value="Prénom" />
                <x-text-input id="prenom" class="mt-1.5 block w-full" type="text" name="prenom" :value="old('prenom')" required autofocus autocomplete="given-name" />
                <x-input-error :messages="$errors->get('prenom')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="nom" value="Nom" />
                <x-text-input id="nom" class="mt-1.5 block w-full" type="text" name="nom" :value="old('nom')" required autocomplete="family-name" />
                <x-input-error :messages="$errors->get('nom')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label for="email" value="Adresse email" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="vous@exemple.com" />
            <p class="champ-aide">Vous y recevrez les nouvelles de votre dossier.</p>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Mot de passe" />
            <x-champ-mot-de-passe id="password" autocomplete="new-password" />
            <p class="champ-aide">8 caractères minimum.</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirmer le mot de passe" />
            <x-champ-mot-de-passe id="password_confirmation" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <p class="text-xs leading-relaxed text-slate-500">En créant un compte, vous reconnaissez avoir pris connaissance de la <a href="{{ route('legal.confidentialite') }}" target="_blank" class="lien">politique de confidentialité</a>.</p>

        <x-primary-button class="btn-lg w-full">Créer mon compte</x-primary-button>
    </form>

    <p class="mt-8 border-t border-slate-100 pt-6 text-center text-sm text-slate-500">
        Déjà inscrit ? <a href="{{ route('login') }}" class="lien">Se connecter</a>
    </p>
</x-guest-layout>
