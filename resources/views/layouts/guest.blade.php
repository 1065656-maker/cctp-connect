<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#101f3b">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        <title>{{ isset($titre) ? $titre.' — ' : '' }}CCTP CONNECT</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white">
        <div class="grid min-h-screen lg:grid-cols-2">
            {{-- Panneau de marque (grand écran) --}}
            <aside class="fond-motif relative hidden overflow-hidden lg:flex lg:flex-col lg:justify-between lg:gap-10 lg:p-12 xl:p-16">
                <div class="grille-points pointer-events-none absolute inset-0"></div>
                <a href="{{ url('/') }}" class="relative w-fit rounded-lg"><x-marque clair /></a>

                <div class="relative max-w-md">
                    <span class="mb-6 inline-flex rounded-3xl bg-white p-3 shadow-2xl shadow-black/30">
                        <img src="/images/cctp-logo.svg" alt="Logo du CCTP" class="h-20 w-auto">
                    </span>
                    <p class="surtitre text-or-300">{{ config('cctp.rattachement') }}</p>
                    <p class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white xl:text-4xl">
                        Votre parcours de formation, suivi de la candidature à l'attestation.
                    </p>
                    <ul class="mt-8 space-y-4 text-sm text-slate-300">
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-or-300/15 text-or-300"><x-icone nom="coche" class="h-4 w-4" /></span> Candidatez en ligne et déposez vos pièces justificatives.</li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-or-300/15 text-or-300"><x-icone nom="coche" class="h-4 w-4" /></span> Suivez l'avancement de votre dossier en temps réel.</li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-or-300/15 text-or-300"><x-icone nom="coche" class="h-4 w-4" /></span> Retrouvez votre emploi du temps, vos supports et vos attestations.</li>
                    </ul>
                </div>

                <p class="relative text-xs text-slate-400">{{ config('cctp.nom') }}</p>
            </aside>

            {{-- Formulaire --}}
            <div class="flex flex-col">
                <div class="flex items-center justify-between px-6 py-5 sm:px-10">
                    <a href="{{ url('/') }}" class="rounded-lg lg:invisible"><x-marque /></a>
                    <a href="{{ url('/') }}" class="lien-fleche text-slate-500 hover:text-marque-900"><x-icone nom="fleche-gauche" class="h-4 w-4" /> Retour au site</a>
                </div>
                <main class="flex flex-1 items-center justify-center px-6 pb-16 sm:px-10">
                    <div class="w-full max-w-md">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
