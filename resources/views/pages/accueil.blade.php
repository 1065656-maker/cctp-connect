@extends('layouts.public')

@section('title', 'CCTP CONNECT — '.config('cctp.nom'))

@section('avant-contenu')
    {{-- Bannière et moteur de recherche --}}
    <section class="fond-espace relative isolate overflow-hidden text-white" data-banniere>
        {{-- Ouverture animée : une fois par visite (?ouverture=1 pour la revoir). Posée ici pour éviter tout clignotement ;
             le délai garantit que le contenu s'affiche même si le script principal ne se charge pas. --}}
        <script>
            (function (banniere) {
                try {
                    var forcer = new URLSearchParams(location.search).has('ouverture');
                    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    if (!forcer && (sessionStorage.getItem('cctp-ouverture') || location.hash)) return;
                    sessionStorage.setItem('cctp-ouverture', '1');
                    banniere.classList.add('ouverture');
                    setTimeout(function () { banniere.classList.remove('ouverture'); }, 5000);
                } catch (e) { /* stockage indisponible : page affichée sans ouverture */ }
            })(document.currentScript.parentElement);
        </script>
        {{-- Photo facultative : déposer public/images/accueil.jpg (une vraie photo du Centre) pour l'afficher --}}
        @if (file_exists(public_path('images/accueil.jpg')))
            <img src="/images/accueil.jpg" alt="" data-parallaxe
                 class="pointer-events-none absolute inset-x-0 -top-[10%] -z-10 h-[120%] w-full object-cover opacity-35 mix-blend-luminosity">
        @endif
        {{-- Globe animé (resources/js/fond-reseau.js) : la couleur des nœuds vient de text-or-300 --}}
        <canvas data-fond-reseau class="pointer-events-none absolute inset-0 -z-10 h-full w-full text-or-300" aria-hidden="true"></canvas>
        <div class="conteneur relative grid gap-8 pb-8 pt-14 sm:pt-20 lg:min-h-[calc(100svh-9.5rem)] lg:grid-cols-12 lg:items-center lg:py-10">
            <div class="lg:col-span-6">
                <p class="surtitre text-or-300" data-entree>{{ config('cctp.rattachement') }}</p>
                <h1 class="mt-4 text-4xl font-extrabold leading-[1.08] tracking-tight text-white sm:text-5xl" data-entree style="--rang: 1">{{ config('cctp.nom') }}</h1>
                <p class="mt-5 max-w-xl text-lg leading-relaxed text-slate-300" data-entree style="--rang: 2">{{ config('cctp.slogan') }}</p>

                <form method="GET" action="{{ route('formations.index') }}" role="search" data-entree style="--rang: 3"
                      class="mt-9 flex max-w-2xl flex-col gap-2 rounded-2xl bg-white p-2 shadow-2xl shadow-black/20 sm:flex-row sm:items-center lg:flex-wrap">
                    <label class="relative flex-1 lg:basis-full">
                        <span class="sr-only">Rechercher une formation</span>
                        <x-icone nom="recherche" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                        <input type="search" name="q" placeholder="Rechercher une formation" aria-label="Rechercher une formation"
                               class="w-full border-0 py-3 pl-11 shadow-none focus:ring-0">
                    </label>
                    <span class="hidden h-8 w-px bg-slate-200 sm:block lg:h-px lg:w-full" aria-hidden="true"></span>
                    <select name="categorie" aria-label="Domaine" class="border-0 py-3 shadow-none focus:ring-0 sm:w-52 lg:w-auto lg:min-w-0 lg:flex-1">
                        <option value="">Tous les domaines</option>
                        @foreach ($categories as $categorie)
                            <option value="{{ $categorie->slug }}">{{ $categorie->nom }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-primaire btn-lg">Rechercher</button>
                </form>

                <div class="mt-6 flex flex-wrap gap-3" data-entree style="--rang: 4">
                    <a href="{{ route('formations.index') }}" class="btn-accent btn-lg">Découvrir nos formations</a>
                    <a href="{{ auth()->check() ? route('formations.index') : route('register') }}" class="btn-clair btn-lg">S'inscrire à une formation</a>
                </div>
            </div>

            {{-- Globe des domaines : raccourcis visuels, les mêmes liens figurent dans « Domaines de formation » --}}
            <div class="relative h-[23rem] sm:h-[28rem] lg:col-span-6 lg:h-[36rem]" data-globe aria-hidden="true">
                @foreach ($categories as $categorie)
                    <a href="{{ route('formations.index', ['categorie' => $categorie->slug]) }}" tabindex="-1" data-noeud class="etiquette-globe">{{ $categorie->nom }}</a>
                @endforeach
            </div>
        </div>

        {{-- Aperçu des prochaines rentrées : donne immédiatement une raison d'agir --}}
        <aside class="relative border-t border-white/10 bg-marque-950/60" aria-label="Prochaines rentrées" data-entree style="--rang: 4">
            <div class="conteneur flex flex-col gap-4 py-5 lg:flex-row lg:items-center lg:gap-8">
                <div class="flex shrink-0 items-baseline justify-between gap-4 lg:block">
                    <p class="text-sm font-bold text-white">Prochaines rentrées</p>
                    <a href="{{ route('calendrier') }}" class="text-xs font-semibold text-or-300 hover:text-or-200">Calendrier complet</a>
                </div>
                <ul class="grid flex-1 gap-3 md:grid-cols-3">
                    @forelse ($prochainesSessions->take(3) as $session)
                        <li>
                            <a href="{{ route('formations.show', $session->formation->slug) }}" class="group flex items-center gap-3 rounded-xl bg-white/[0.06] p-2.5 transition hover:bg-white/[0.12]">
                                <span class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-lg bg-white text-marque-900">
                                    <span class="text-base font-extrabold leading-none">{{ $session->date_debut->format('d') }}</span>
                                    <span class="mt-0.5 text-[0.65rem] font-bold uppercase tracking-wide text-or-600">{{ $session->date_debut->locale('fr')->isoFormat('MMM') }}</span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-white">{{ $session->formation->titre }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-300">{{ $session->placesRestantes() }} place(s) restante(s)</span>
                                </span>
                                <x-icone nom="fleche-droite" class="h-4 w-4 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-or-300" />
                            </a>
                        </li>
                    @empty
                        <li class="text-sm text-slate-300 md:col-span-3">Les prochaines dates seront annoncées ici.</li>
                    @endforelse
                </ul>
            </div>
        </aside>
    </section>
@endsection

@section('content')
    {{-- Domaines de formation --}}
    <section>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="surtitre">Explorer</p>
                <h2 class="titre-section mt-2">Domaines de formation</h2>
            </div>
            <a href="{{ route('formations.index') }}" class="lien-fleche">Tout le catalogue <x-icone nom="fleche-droite" class="h-4 w-4" /></a>
        </div>
        <div class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" data-cascade>
            @foreach ($categories as $categorie)
                <a href="{{ route('formations.index', ['categorie' => $categorie->slug]) }}" style="--rang: {{ $loop->index }}"
                   class="group flex items-center gap-4 rounded-2xl border border-slate-200 bg-white px-5 py-4 transition hover:border-marque-200 hover:shadow-carte">
                    <x-icone-domaine :slug="$categorie->slug" class="h-10 w-10 text-marque-700 transition duration-200 group-hover:scale-110" />
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold leading-snug text-marque-900">{{ $categorie->nom }}</span>
                        <span class="mt-0.5 block text-sm {{ $categorie->nb_formations > 0 ? 'font-medium text-or-600' : 'text-slate-400' }}">
                            {{ $categorie->nb_formations > 0 ? $categorie->nb_formations.' formation'.($categorie->nb_formations > 1 ? 's' : '') : 'Bientôt disponible' }}
                        </span>
                    </span>
                    <x-icone nom="chevron-droite" class="h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-or-600" />
                </a>
            @endforeach
        </div>
    </section>

    {{-- Formations mises en avant --}}
    <section class="mt-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="surtitre">Catalogue</p>
                <h2 class="titre-section mt-2">{{ $misesEnAvant->isNotEmpty() ? 'Formations à la une' : 'Dernières formations' }}</h2>
            </div>
            <a href="{{ route('formations.index') }}" class="lien-fleche">Voir toutes les formations <x-icone nom="fleche-droite" class="h-4 w-4" /></a>
        </div>
        @php $formationsAccueil = $misesEnAvant->isNotEmpty() ? $misesEnAvant : $dernieresFormations; @endphp
        @if ($formationsAccueil->isEmpty())
            <p class="vide mt-8">Les formations seront publiées prochainement.</p>
        @else
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($formationsAccueil as $formation) @include('formations._carte') @endforeach
            </div>
        @endif
    </section>

    {{-- Prochaines sessions --}}
    <section class="mt-20 grid gap-10 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <p class="surtitre">Agenda</p>
            <h2 class="titre-section mt-2">Prochaines sessions</h2>
            <p class="mt-3 text-slate-500">Les sessions ouvertes aux inscriptions, avec les places encore disponibles.</p>
            <a href="{{ route('calendrier') }}" class="btn-secondaire mt-6"><x-icone nom="calendrier" class="h-4 w-4" /> Voir le calendrier</a>
        </div>
        <div class="space-y-3 lg:col-span-8">
            @forelse ($prochainesSessions as $session)
                @php $places = $session->placesRestantes(); @endphp
                <a href="{{ route('formations.show', $session->formation->slug) }}" class="carte-interactive flex items-center gap-5 p-4 sm:p-5">
                    <span class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-xl bg-marque-50 text-marque-900">
                        <span class="text-xl font-extrabold leading-none">{{ $session->date_debut->format('d') }}</span>
                        <span class="mt-1 text-[0.65rem] font-bold uppercase tracking-wide text-or-600">{{ $session->date_debut->locale('fr')->isoFormat('MMM YYYY') }}</span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold text-slate-900">{{ $session->formation->titre }}</span>
                        <span class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
                            <span class="inline-flex items-center gap-1.5"><x-icone nom="horloge" class="h-4 w-4" /> {{ $session->date_debut->format('d/m/Y H:i') }}</span>
                            @if ($session->salle) <span class="inline-flex items-center gap-1.5"><x-icone nom="lieu" class="h-4 w-4" /> Lieu : {{ $session->salle->nom }}</span> @endif
                        </span>
                    </span>
                    <span class="pastille hidden shrink-0 sm:inline-flex {{ $places <= 3 ? 'bg-orange-50 text-orange-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $places }} place(s) restante(s)</span>
                </a>
            @empty
                <p class="vide">Aucune session ouverte pour le moment.</p>
            @endforelse
        </div>
    </section>

    {{-- Avantages du CCTP : uniquement si le Centre en a fourni (config/accueil.php) --}}
    @if (! empty(config('accueil.avantages')))
        <section class="mt-20">
            <p class="surtitre">Nos atouts</p>
            <h2 class="titre-section mt-2">Pourquoi choisir le CCTP</h2>
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (config('accueil.avantages') as $avantage)
                    <div class="carte p-6">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-or-100 text-or-700"><x-icone nom="coche" /></span>
                        <h3 class="mt-4 font-bold text-slate-900">{{ $avantage['titre'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $avantage['texte'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Présentation du Centre --}}
    <section class="mt-20 grid gap-8 rounded-3xl bg-white p-8 ring-1 ring-slate-200/80 sm:p-12 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <p class="surtitre">Qui sommes-nous</p>
            <h2 class="titre-section mt-2">Le Centre</h2>
            <img src="/images/cctp-logo.svg" alt="Logo du CCTP" class="mt-6 h-28 w-auto">
        </div>
        <div class="lg:col-span-8">
            @if (filled(config('cctp.presentation')))
                <p class="text-lg leading-relaxed text-slate-600">{!! nl2br(e(config('cctp.presentation'))) !!}</p>
            @else
                <p class="vide text-left">Texte de présentation à fournir par le CCTP.</p>
            @endif
            <a href="{{ route('apropos') }}" class="lien-fleche mt-5">En savoir plus <x-icone nom="fleche-droite" class="h-4 w-4" /></a>
        </div>
    </section>

    {{-- Actualités --}}
    <section class="mt-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="surtitre">À la une</p>
                <h2 class="titre-section mt-2">Actualités et événements</h2>
            </div>
            <a href="{{ route('actualites.index') }}" class="lien-fleche">Tout voir <x-icone nom="fleche-droite" class="h-4 w-4" /></a>
        </div>
        @if ($actualites->isEmpty())
            <p class="vide mt-8">Les actualités du Centre seront publiées prochainement.</p>
        @else
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                @foreach ($actualites as $actualite)
                    <article class="carte-interactive group relative flex flex-col p-6">
                        <div class="flex items-center justify-between gap-2">
                            <span class="pastille bg-or-100 text-or-700">{{ $actualite->libelleType() }}</span>
                            <time class="text-xs text-slate-400" datetime="{{ $actualite->publiee_le?->toDateString() }}">{{ $actualite->publiee_le?->format('d/m/Y') }}</time>
                        </div>
                        <h3 class="mt-4 flex-1 text-lg font-bold leading-snug text-slate-900 group-hover:text-marque-800">
                            <a href="{{ route('actualites.show', $actualite->slug) }}" class="after:absolute after:inset-0">{{ $actualite->titre }}</a>
                        </h3>
                        <span class="lien-fleche mt-5" aria-hidden="true">Lire <x-icone nom="fleche-droite" class="h-4 w-4" /></span>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Témoignages : uniquement des témoignages authentiques fournis par le Centre --}}
    @if (! empty(config('accueil.temoignages')))
        <section class="mt-20">
            <p class="surtitre">Ils en parlent</p>
            <h2 class="titre-section mt-2">Témoignages</h2>
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (config('accueil.temoignages') as $temoignage)
                    <blockquote class="carte flex flex-col p-6">
                        <span class="text-4xl font-extrabold leading-none text-or-300" aria-hidden="true">“</span>
                        <p class="mt-2 flex-1 leading-relaxed text-slate-700">« {{ $temoignage['texte'] }} »</p>
                        <footer class="mt-5 border-t border-slate-100 pt-4 text-sm font-semibold text-slate-900">{{ $temoignage['nom'] }}
                            @if (! empty($temoignage['role'])) <span class="block font-normal text-slate-500">{{ $temoignage['role'] }}</span> @endif
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Entreprises (lien affiché dès que la page existe) --}}
    @if (\Illuminate\Support\Facades\Route::has('entreprises'))
        <section class="fond-motif relative mt-20 overflow-hidden rounded-3xl p-8 text-white sm:p-12">
            <div class="grille-points pointer-events-none absolute inset-0"></div>
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl">
                    <p class="surtitre text-or-300">Entreprises et organisations</p>
                    <h2 class="mt-3 text-2xl font-extrabold text-white sm:text-3xl">Une formation pensée pour vos équipes</h2>
                    <p class="mt-3 text-slate-300">Besoin d'une formation adaptée à vos équipes ? Décrivez-nous votre besoin.</p>
                </div>
                <a href="{{ route('entreprises') }}" class="btn-accent btn-lg shrink-0">Demander une formation sur mesure</a>
            </div>
        </section>
    @endif

    {{-- Partenaires institutionnels : uniquement ceux saisis dans l'administration --}}
    @if ($partenaires->isNotEmpty())
        <section class="mt-20 text-center">
            <p class="surtitre">Ils nous font confiance</p>
            <h2 class="titre-section mt-2">Partenaires institutionnels</h2>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                @foreach ($partenaires as $partenaire)
                    @php $contenu = $partenaire->urlLogo()
                        ? '<img src="'.e($partenaire->urlLogo()).'" alt="'.e($partenaire->nom).'" class="max-h-12 max-w-[9rem] object-contain grayscale transition group-hover:grayscale-0" onerror="const n=document.createElement(\'span\');n.className=\'font-semibold text-slate-700\';n.textContent=this.alt;this.replaceWith(n)">'
                        : '<span class="font-semibold text-slate-700">'.e($partenaire->nom).'</span>'; @endphp
                    @if ($partenaire->url)
                        <a href="{{ $partenaire->url }}" target="_blank" rel="noopener noreferrer" title="{{ $partenaire->nom }}" class="group flex h-20 items-center rounded-2xl border border-slate-200/80 bg-white px-6 transition hover:shadow-carte">{!! $contenu !!}</a>
                    @else
                        <span title="{{ $partenaire->nom }}" class="group flex h-20 items-center rounded-2xl border border-slate-200/80 bg-white px-6">{!! $contenu !!}</span>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    {{-- Contact --}}
    <section class="mt-20 carte p-8 sm:p-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="surtitre">Une question ?</p>
                <h2 class="titre-section mt-2">Nous contacter</h2>
            </div>
            <a href="{{ route('contact') }}" class="btn-primaire"><x-icone nom="courrier" class="h-4 w-4" /> Écrire au Centre</a>
        </div>
        <dl class="mt-8 grid gap-6 text-sm sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['adresse' => ['Adresse', 'lieu'], 'telephone' => ['Téléphone', 'telephone'], 'email' => ['Email', 'courrier'], 'horaires' => ["Horaires d'ouverture", 'horloge']] as $cle => [$libelle, $icone])
                <div class="flex gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-marque-50 text-marque-800"><x-icone :nom="$icone" class="h-5 w-5" /></span>
                    <div>
                        <dt class="text-slate-500">{{ $libelle }}</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800">
                            @if (filled(config('cctp.contact.'.$cle))) {!! nl2br(e(config('cctp.contact.'.$cle))) !!}
                            @else <span class="font-normal text-slate-400">À confirmer par le CCTP</span> @endif
                        </dd>
                    </div>
                </div>
            @endforeach
        </dl>
    </section>
@endsection
