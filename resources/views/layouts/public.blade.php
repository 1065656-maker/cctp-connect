<!DOCTYPE html>
<html lang="fr" class="scroll-pt-24">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CCTP CONNECT')</title>
    <meta name="description" content="@yield('description', config('cctp.slogan'))">
    <meta name="theme-color" content="#153264">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#contenu" class="lien-evitement">Aller au contenu</a>

    @php
        $liensPublics = [
            ['accueil', 'Accueil', url('/'), request()->is('/')],
            ['catalogue', 'Formations', route('formations.index'), request()->routeIs('formations.*')],
            ['calendrier', 'Calendrier', route('calendrier'), request()->routeIs('calendrier')],
            ['journal', 'Actualités', route('actualites.index'), request()->routeIs('actualites.*')],
            ['entreprise', 'Entreprises', route('entreprises'), request()->routeIs('entreprises')],
            ['info', 'À propos', route('apropos'), request()->routeIs('apropos')],
            ['courrier', 'Contact', route('contact'), request()->routeIs('contact')],
        ];
    @endphp

    <header x-data="{ menu: false }" @keydown.escape.window="if (menu) { menu = false; $refs.boutonMenu.focus() }"
            @click.outside="menu = false" @focusin.window="if (! $root.contains($event.target)) menu = false"
            class="sticky top-0 z-40 {{ request()->is('/') ? 'bg-marque-950' : 'bg-marque-900' }} text-white shadow-[0_1px_0_rgba(255,255,255,.06)]">
        <div class="conteneur relative flex h-16 items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="rounded-lg" aria-label="CCTP CONNECT, accueil">
                <x-marque clair />
            </a>

            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-accent hidden whitespace-nowrap sm:inline-flex">
                        <x-icone nom="utilisateur" class="h-4 w-4" /> Mon espace
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn hidden whitespace-nowrap px-3 text-white/85 hover:text-white sm:inline-flex">Connexion</a>
                    <a href="{{ route('register') }}" class="btn-accent hidden whitespace-nowrap sm:inline-flex">Créer un compte</a>
                @endauth

                <button type="button" x-ref="boutonMenu" @click="menu = !menu"
                        class="inline-flex h-10 items-center gap-2 rounded-lg px-2.5 text-sm font-semibold text-white transition hover:bg-white/10 sm:border sm:border-white/25 sm:px-3.5"
                        :class="menu && 'bg-white/10'" aria-expanded="false" :aria-expanded="menu.toString()" aria-controls="menu-principal">
                    <x-icone nom="menu" x-show="!menu" class="h-6 w-6 sm:h-5 sm:w-5" />
                    <x-icone nom="croix" x-show="menu" x-cloak class="h-6 w-6 sm:h-5 sm:w-5" />
                    <span class="sr-only sm:not-sr-only">Menu</span>
                </button>
            </div>

            {{-- Menu déroulant : pleine largeur sur téléphone, panneau aligné à droite au-delà --}}
            <div id="menu-principal" x-show="menu" x-cloak
                 x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="-translate-y-2 opacity-0"
                 x-transition:leave="transition duration-100 ease-in" x-transition:leave-end="-translate-y-2 opacity-0"
                 class="absolute inset-x-0 top-full max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-white/10 bg-marque-950 p-3 shadow-2xl shadow-black/40 sm:left-auto sm:right-6 sm:mt-2 sm:max-h-[calc(100dvh-5rem)] sm:w-72 sm:rounded-2xl sm:border sm:p-2 lg:right-8">
                <nav class="space-y-0.5" aria-label="Navigation principale">
                    @foreach ($liensPublics as [$icone, $libelle, $url, $actif])
                        <a href="{{ $url }}" class="nav-menu" @if ($actif) aria-current="page" @endif><x-icone :nom="$icone" /> {{ $libelle }}</a>
                    @endforeach
                </nav>
                <div class="mt-3 grid gap-2 border-t border-white/10 pt-3 sm:hidden">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-accent">Mon espace</a>
                    @else
                        <a href="{{ route('register') }}" class="btn-accent">Créer un compte</a>
                        <a href="{{ route('login') }}" class="btn-clair">Connexion</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    @yield('avant-contenu')

    <main id="contenu" tabindex="-1" class="conteneur flex-1 py-10 focus:outline-none sm:py-14">
        @yield('content')
    </main>

    <footer class="fond-motif mt-16 text-slate-300">
        <div class="conteneur grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <x-marque clair />
                <p class="mt-5 max-w-sm text-sm font-semibold text-white">{{ config('cctp.nom') }}</p>
                <p class="mt-1 max-w-sm text-sm">{{ config('cctp.rattachement') }}</p>
                <a href="{{ route('formations.index') }}" class="btn-accent mt-6">Explorer le catalogue <x-icone nom="fleche-droite" class="h-4 w-4" /></a>
            </div>
            <div class="lg:col-span-3">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-or-300">Se former</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('formations.index') }}" class="hover:text-white">Catalogue des formations</a></li>
                    <li><a href="{{ route('calendrier') }}" class="hover:text-white">Calendrier des sessions</a></li>
                    <li><a href="{{ route('entreprises') }}" class="hover:text-white">Formations pour les entreprises</a></li>
                    <li><a href="{{ route('verification.formulaire') }}" class="hover:text-white">Vérifier une attestation</a></li>
                    @if (\App\Models\DocumentPublic::where('actif', true)->exists())
                        <li><a href="{{ route('documents.index') }}" class="hover:text-white">Documents à télécharger</a></li>
                    @endif
                </ul>
            </div>
            <div class="lg:col-span-4">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-or-300">Nous joindre</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @if (config('cctp.contact.email'))
                        <li class="flex items-center gap-2"><x-icone nom="courrier" class="h-4 w-4 text-or-300" /><a href="mailto:{{ config('cctp.contact.email') }}" class="hover:text-white">{{ config('cctp.contact.email') }}</a></li>
                    @endif
                    @if (config('cctp.contact.telephone'))
                        <li class="flex items-center gap-2"><x-icone nom="telephone" class="h-4 w-4 text-or-300" /><a href="tel:{{ preg_replace('/\s+/', '', config('cctp.contact.telephone')) }}" class="hover:text-white">{{ config('cctp.contact.telephone') }}</a></li>
                    @endif
                    @if (! config('cctp.contact.email') && ! config('cctp.contact.telephone'))
                        <li class="text-slate-400">Coordonnées à confirmer par le CCTP</li>
                    @endif
                    <li><a href="{{ route('contact') }}" class="hover:text-white">Formulaire de contact</a></li>
                    <li><a href="{{ route('apropos') }}" class="hover:text-white">À propos du Centre</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="conteneur flex flex-col gap-3 py-5 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between">
                <p>© {{ date('Y') }} CCTP CONNECT · {{ config('cctp.slogan') }}</p>
                <p class="flex gap-4">
                    <a href="{{ route('legal.mentions') }}" class="hover:text-white">Mentions légales</a>
                    <a href="{{ route('legal.confidentialite') }}" class="hover:text-white">Confidentialité</a>
                </p>
            </div>
        </div>
    </footer>
</body>
</html>
