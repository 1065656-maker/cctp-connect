<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#153264">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        {{-- Titre d'onglet : repris automatiquement de l'en-tête de la page --}}
        <title>{{ isset($header) && filled(trim(strip_tags($header))) ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($header))), 60).' — ' : '' }}CCTP CONNECT</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <a href="#contenu" class="lien-evitement">Aller au contenu</a>

        <div class="min-h-screen bg-slate-50">
            @include('layouts.navigation')

            @isset($header)
                <header class="border-b border-slate-200 bg-white">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 [&_h2]:text-2xl [&_h2]:font-extrabold [&_h2]:tracking-tight [&_h2]:text-marque-900">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main id="contenu" tabindex="-1" class="pb-16 focus:outline-none">
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
