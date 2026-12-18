@auth
    <form method="POST" action="{{ route('candidatures.creer', $formation->slug) }}">
        @csrf
        <button class="btn-primaire btn-lg w-full">Candidater à cette formation <x-icone nom="fleche-droite" class="h-4 w-4" /></button>
    </form>
    <p class="mt-2 text-center text-xs text-slate-500">Votre dossier reste modifiable jusqu'à sa soumission.</p>
@else
    <a href="{{ route('login') }}" class="btn-primaire btn-lg w-full">Se connecter pour candidater</a>
    <p class="mt-3 text-center text-sm text-slate-500">Pas encore de compte ? <a href="{{ route('register') }}" class="lien">Créez-en un</a>.</p>
@endauth
