@extends('layouts.public')

@section('title', 'CCTP CONNECT — '.config('cctp.nom'))

@section('content')
    {{-- Bannière et moteur de recherche --}}
    <section class="-mx-4 -mt-8 bg-gradient-to-br from-blue-900 to-blue-700 px-4 py-14 text-white sm:rounded-b-xl">
        <div class="mx-auto max-w-6xl">
            <p class="text-sm uppercase tracking-widest text-blue-200">{{ config('cctp.rattachement') }}</p>
            <h1 class="mt-3 max-w-3xl text-3xl font-bold leading-tight sm:text-4xl">{{ config('cctp.nom') }}</h1>
            <p class="mt-4 max-w-2xl text-lg text-blue-100">{{ config('cctp.slogan') }}</p>

            <form method="GET" action="{{ route('formations.index') }}" class="mt-8 flex max-w-3xl flex-col gap-2 rounded-lg bg-white p-3 shadow-lg sm:flex-row">
                <input type="search" name="q" placeholder="Rechercher une formation" aria-label="Rechercher une formation"
                       class="flex-1 rounded border-slate-300 text-slate-800">
                <select name="categorie" aria-label="Domaine" class="rounded border-slate-300 text-slate-800">
                    <option value="">Tous les domaines</option>
                    @foreach ($categories as $categorie)
                        <option value="{{ $categorie->slug }}">{{ $categorie->nom }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded bg-blue-900 px-6 py-2 font-semibold text-white hover:bg-blue-800">Rechercher</button>
            </form>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('formations.index') }}" class="rounded bg-white px-5 py-3 font-semibold text-blue-900 hover:bg-blue-50">Découvrir nos formations</a>
                <a href="{{ auth()->check() ? route('formations.index') : route('register') }}"
                   class="rounded border border-white px-5 py-3 font-semibold hover:bg-blue-800">S'inscrire à une formation</a>
            </div>
        </div>
    </section>

    {{-- Présentation du Centre --}}
    <section class="mt-12">
        <h2 class="text-2xl font-bold text-blue-900">Le Centre</h2>
        @if (filled(config('cctp.presentation')))
            <p class="mt-3 max-w-3xl leading-relaxed">{!! nl2br(e(config('cctp.presentation'))) !!}</p>
        @else
            <p class="mt-3 rounded border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-500">Texte de présentation à fournir par le CCTP.</p>
        @endif
        <a href="{{ route('apropos') }}" class="mt-3 inline-block text-sm font-medium text-blue-900 hover:underline">En savoir plus →</a>
    </section>

    {{-- Domaines de formation --}}
    <section class="mt-12">
        <h2 class="text-2xl font-bold text-blue-900">Domaines de formation</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($categories as $categorie)
                <a href="{{ route('formations.index', ['categorie' => $categorie->slug]) }}" class="flex items-center justify-between rounded-lg bg-white p-4 shadow-sm hover:shadow">
                    <span class="font-medium text-slate-900">{{ $categorie->nom }}</span>
                    @if ($categorie->nb_formations > 0)
                        <span class="rounded-full bg-blue-50 px-2 py-0.5 text-xs text-blue-900">{{ $categorie->nb_formations }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </section>

    {{-- Formations mises en avant --}}
    <section class="mt-12">
        <div class="flex items-end justify-between">
            <h2 class="text-2xl font-bold text-blue-900">{{ $misesEnAvant->isNotEmpty() ? 'Formations à la une' : 'Dernières formations' }}</h2>
            <a href="{{ route('formations.index') }}" class="text-sm font-medium text-blue-900 hover:underline">Tout le catalogue →</a>
        </div>
        @php $formationsAccueil = $misesEnAvant->isNotEmpty() ? $misesEnAvant : $dernieresFormations; @endphp
        @if ($formationsAccueil->isEmpty())
            <p class="mt-4 rounded border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-500">Les formations seront publiées prochainement.</p>
        @else
            <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($formationsAccueil as $formation) @include('formations._carte') @endforeach
            </div>
        @endif
    </section>

    {{-- Prochaines sessions --}}
    <section class="mt-12">
        <div class="flex items-end justify-between">
            <h2 class="text-2xl font-bold text-blue-900">Prochaines sessions</h2>
            <a href="{{ route('calendrier') }}" class="text-sm font-medium text-blue-900 hover:underline">Voir le calendrier →</a>
        </div>
        @forelse ($prochainesSessions as $session)
            <a href="{{ route('formations.show', $session->formation->slug) }}" class="mt-3 block rounded-lg bg-white p-4 shadow-sm hover:shadow">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold text-slate-900">{{ $session->formation->titre }}</span>
                    <span class="text-sm text-slate-500">{{ $session->date_debut->format('d/m/Y H:i') }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    @if ($session->salle) Lieu : {{ $session->salle->nom }} · @endif
                    {{ $session->placesRestantes() }} place(s) restante(s)
                </p>
            </a>
        @empty
            <p class="mt-4 rounded border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-500">Aucune session ouverte pour le moment.</p>
        @endforelse
    </section>

    {{-- Avantages du CCTP : uniquement si le Centre en a fourni (config/accueil.php) --}}
    @if (! empty(config('accueil.avantages')))
        <section class="mt-12">
            <h2 class="text-2xl font-bold text-blue-900">Pourquoi choisir le CCTP</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (config('accueil.avantages') as $avantage)
                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <h3 class="font-semibold text-slate-900">{{ $avantage['titre'] }}</h3>
                        <p class="mt-2 text-sm text-slate-600">{{ $avantage['texte'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Actualités --}}
    <section class="mt-12">
        <div class="flex items-end justify-between">
            <h2 class="text-2xl font-bold text-blue-900">Actualités et événements</h2>
            <a href="{{ route('actualites.index') }}" class="text-sm font-medium text-blue-900 hover:underline">Tout voir →</a>
        </div>
        @if ($actualites->isEmpty())
            <p class="mt-4 rounded border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-500">Les actualités du Centre seront publiées prochainement.</p>
        @else
            <div class="mt-4 grid gap-6 sm:grid-cols-3">
                @foreach ($actualites as $actualite)
                    <article class="rounded-lg bg-white p-5 shadow-sm">
                        <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">{{ $actualite->libelleType() }}</span>
                        <h3 class="mt-2 font-semibold text-slate-900">{{ $actualite->titre }}</h3>
                        <p class="mt-1 text-xs text-slate-400">{{ $actualite->publiee_le?->format('d/m/Y') }}</p>
                        <a href="{{ route('actualites.show', $actualite->slug) }}" class="mt-3 inline-block text-sm font-medium text-blue-900 hover:underline">Lire →</a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Témoignages : uniquement des témoignages authentiques fournis par le Centre --}}
    @if (! empty(config('accueil.temoignages')))
        <section class="mt-12">
            <h2 class="text-2xl font-bold text-blue-900">Témoignages</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (config('accueil.temoignages') as $temoignage)
                    <blockquote class="rounded-lg bg-white p-5 shadow-sm">
                        <p class="text-sm italic text-slate-700">« {{ $temoignage['texte'] }} »</p>
                        <footer class="mt-3 text-sm font-medium text-slate-900">{{ $temoignage['nom'] }}
                            @if (! empty($temoignage['role'])) <span class="font-normal text-slate-500">— {{ $temoignage['role'] }}</span> @endif
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Entreprises (lien affiché dès que la page existe) --}}
    @if (\Illuminate\Support\Facades\Route::has('entreprises'))
        <section class="mt-12 rounded-lg bg-blue-900 p-6 text-white">
            <h2 class="text-xl font-bold">Entreprises et organisations</h2>
            <p class="mt-1 text-blue-100">Besoin d'une formation adaptée à vos équipes ? Décrivez-nous votre besoin.</p>
            <a href="{{ route('entreprises') }}" class="mt-4 inline-block rounded bg-white px-5 py-2 font-semibold text-blue-900 hover:bg-blue-50">Demander une formation sur mesure</a>
        </section>
    @endif

    {{-- Partenaires institutionnels : uniquement ceux saisis dans l'administration --}}
    @if ($partenaires->isNotEmpty())
        <section class="mt-12">
            <h2 class="text-2xl font-bold text-blue-900">Partenaires institutionnels</h2>
            <div class="mt-4 flex flex-wrap items-center gap-4">
                @foreach ($partenaires as $partenaire)
                    @php $contenu = $partenaire->urlLogo()
                        ? '<img src="'.e($partenaire->urlLogo()).'" alt="'.e($partenaire->nom).'" class="max-h-14 max-w-[9rem] object-contain">'
                        : '<span class="font-medium text-slate-700">'.e($partenaire->nom).'</span>'; @endphp
                    @if ($partenaire->url)
                        <a href="{{ $partenaire->url }}" target="_blank" rel="noopener noreferrer" title="{{ $partenaire->nom }}" class="flex items-center rounded-lg bg-white px-4 py-3 shadow-sm hover:shadow">{!! $contenu !!}</a>
                    @else
                        <span title="{{ $partenaire->nom }}" class="flex items-center rounded-lg bg-white px-4 py-3 shadow-sm">{!! $contenu !!}</span>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    {{-- Contact --}}
    <section class="mt-12 rounded-lg bg-white p-6 shadow-sm">
        <h2 class="text-2xl font-bold text-blue-900">Nous contacter</h2>
        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['adresse' => 'Adresse', 'telephone' => 'Téléphone', 'email' => 'Email', 'horaires' => "Horaires d'ouverture"] as $cle => $libelle)
                <div>
                    <dt class="text-slate-500">{{ $libelle }}</dt>
                    <dd class="font-medium">
                        @if (filled(config('cctp.contact.'.$cle))) {!! nl2br(e(config('cctp.contact.'.$cle))) !!}
                        @else <span class="font-normal text-slate-400">À confirmer par le CCTP</span> @endif
                    </dd>
                </div>
            @endforeach
        </dl>
        <a href="{{ route('contact') }}" class="mt-4 inline-block rounded bg-blue-900 px-5 py-2 text-sm font-medium text-white hover:bg-blue-800">Écrire au Centre</a>
    </section>
@endsection
