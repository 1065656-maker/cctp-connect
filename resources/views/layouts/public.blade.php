<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CCTP CONNECT')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <header class="bg-blue-900 text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4">
            <a href="{{ url('/') }}" class="text-xl font-bold tracking-tight">CCTP CONNECT</a>
            <nav class="flex flex-wrap items-center gap-5 text-sm">
                <a href="{{ url('/') }}" class="hover:underline">Accueil</a>
                <a href="{{ route('apropos') }}" class="hover:underline">À propos</a>
                <a href="{{ route('formations.index') }}" class="hover:underline">Formations</a>
                <a href="{{ route('actualites.index') }}" class="hover:underline">Actualités</a>
                <a href="{{ route('entreprises') }}" class="hover:underline">Entreprises</a>
                <a href="{{ route('calendrier') }}" class="hover:underline">Calendrier</a>
                <a href="{{ route('contact') }}" class="hover:underline">Contact</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded bg-white px-3 py-1.5 font-medium text-blue-900">Mon espace</a>
                @else
                    <a href="{{ route('login') }}" class="hover:underline">Connexion</a>
                    <a href="{{ route('register') }}" class="rounded bg-white px-3 py-1.5 font-medium text-blue-900">S'inscrire</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @yield('content')
    </main>

    <footer class="mt-12 bg-blue-950 text-blue-100">
        <div class="mx-auto grid max-w-6xl gap-6 px-4 py-8 text-sm sm:grid-cols-3">
            <div>
                <p class="font-semibold text-white">{{ config('cctp.nom') }}</p>
                <p class="mt-1">{{ config('cctp.rattachement') }}</p>
            </div>
            <div>
                <p class="font-semibold text-white">Navigation</p>
                <ul class="mt-1 space-y-1">
                    <li><a href="{{ route('formations.index') }}" class="hover:underline">Catalogue des formations</a></li>
                    <li><a href="{{ route('apropos') }}" class="hover:underline">À propos</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:underline">Contact</a></li>
                    <li><a href="{{ route('verification.formulaire') }}" class="hover:underline">Vérifier une attestation</a></li>
                    <li><a href="{{ route('legal.mentions') }}" class="hover:underline">Mentions légales</a></li>
                    <li><a href="{{ route('legal.confidentialite') }}" class="hover:underline">Politique de confidentialité</a></li>
                    @if (\App\Models\DocumentPublic::where('actif', true)->exists())
                        <li><a href="{{ route('documents.index') }}" class="hover:underline">Documents à télécharger</a></li>
                    @endif
                </ul>
            </div>
            <div>
                <p class="font-semibold text-white">Contact</p>
                <ul class="mt-1 space-y-1">
                    @if (config('cctp.contact.email')) <li>{{ config('cctp.contact.email') }}</li> @endif
                    @if (config('cctp.contact.telephone')) <li>{{ config('cctp.contact.telephone') }}</li> @endif
                    @if (! config('cctp.contact.email') && ! config('cctp.contact.telephone'))
                        <li>Coordonnées à confirmer par le CCTP</li>
                    @endif
                </ul>
            </div>
        </div>
        <p class="border-t border-blue-900 py-3 text-center text-xs text-blue-300">{{ config('cctp.slogan') }}</p>
    </footer>
</body>
</html>
