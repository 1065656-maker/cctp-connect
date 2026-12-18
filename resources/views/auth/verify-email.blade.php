<x-guest-layout>
    <x-slot name="titre">Vérifiez votre adresse email</x-slot>

    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-marque-50 text-marque-800"><x-icone nom="courrier" class="h-7 w-7" /></span>
    <h1 class="mt-6 text-3xl font-extrabold tracking-tight">Vérifiez votre boîte mail</h1>
    <p class="mt-3 text-sm leading-relaxed text-slate-500">
        Merci pour votre inscription ! Cliquez sur le lien que nous venons de vous envoyer pour confirmer votre adresse.
        Pensez à regarder dans les courriers indésirables.
    </p>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mt-6" status="Un nouveau lien de vérification vient d'être envoyé à votre adresse email." />
    @endif

    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>Renvoyer l'email</x-primary-button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-fantome">Se déconnecter</button>
        </form>
    </div>
</x-guest-layout>
