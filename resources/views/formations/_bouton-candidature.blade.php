@auth
    <form method="POST" action="{{ route('candidatures.creer', $formation->slug) }}">
        @csrf
        <button class="rounded bg-blue-900 px-6 py-3 font-semibold text-white hover:bg-blue-800">Candidater à cette formation</button>
    </form>
@else
    <a href="{{ route('login') }}" class="inline-block rounded bg-blue-900 px-6 py-3 font-semibold text-white hover:bg-blue-800">Se connecter pour candidater</a>
    <p class="mt-2 text-sm text-slate-500">Pas encore de compte ? <a href="{{ route('register') }}" class="text-blue-900 underline">Créez-en un</a>.</p>
@endauth
