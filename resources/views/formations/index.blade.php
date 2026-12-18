@extends('layouts.public')

@section('title', 'Catalogue des formations — CCTP CONNECT')

@section('content')
    @php
        $cles = ['categorie', 'niveau', 'modalite', 'public', 'duree', 'dispo'];
        $nbFiltres = collect($cles)->filter(fn ($k) => request()->filled($k))->count();
        $libellesPublic = ['etudiants' => 'Étudiants', 'professionnels' => 'Professionnels'];
        $libellesDuree = ['courte' => 'Courte (20 h ou moins)', 'moyenne' => 'Moyenne (21 à 60 h)', 'longue' => 'Longue (plus de 60 h)'];

        // Pastilles des filtres actifs, chacune avec un lien pour retirer ce filtre
        $pastilles = [];
        if (request()->filled('q')) $pastilles['q'] = '« '.request('q').' »';
        if (request()->filled('categorie')) $pastilles['categorie'] = optional($categories->firstWhere('slug', request('categorie')))->nom ?? request('categorie');
        if (request()->filled('niveau')) $pastilles['niveau'] = \App\Models\Formation::NIVEAUX[request('niveau')] ?? request('niveau');
        if (request()->filled('modalite')) $pastilles['modalite'] = \App\Models\Formation::MODALITES[request('modalite')] ?? request('modalite');
        if (request()->filled('public')) $pastilles['public'] = $libellesPublic[request('public')] ?? request('public');
        if (request()->filled('duree')) $pastilles['duree'] = $libellesDuree[request('duree')] ?? request('duree');
        if (request()->boolean('dispo')) $pastilles['dispo'] = 'Session ouverte à venir';
    @endphp

    <header class="max-w-3xl">
        <p class="surtitre">Catalogue</p>
        <h1 class="mt-2 text-4xl font-extrabold tracking-tight">Catalogue des formations</h1>
        <p class="mt-3 text-lg text-slate-600">Trouvez la formation qui correspond à votre projet.</p>
    </header>

    <form method="GET" action="{{ route('formations.index') }}" role="search" x-data="{ filtres: {{ $nbFiltres ? 'true' : 'false' }} }"
          class="carte mt-8 p-3 sm:p-4">
        <div class="flex flex-col gap-2 sm:flex-row">
            <label class="relative flex-1">
                <span class="sr-only">Rechercher une formation</span>
                <x-icone nom="recherche" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher une formation par son nom" aria-label="Rechercher une formation"
                       class="w-full py-3 pl-11">
            </label>
            <button type="button" @click="filtres = !filtres" class="btn-secondaire py-3" :aria-expanded="filtres.toString()" aria-controls="filtres">
                <x-icone nom="filtre" class="h-4 w-4" /> Filtrer les résultats
                @if ($nbFiltres) <span class="pastille bg-marque-900 text-white">{{ $nbFiltres }}</span> @endif
            </button>
            <button type="submit" class="btn-primaire py-3 sm:px-6">Rechercher</button>
        </div>

        <div id="filtres" x-show="filtres" @if (! $nbFiltres) x-cloak @endif x-transition.opacity class="mt-4 border-t border-slate-100 pt-4">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <label class="block">
                    <span class="champ-label text-xs">Catégorie</span>
                    <select name="categorie" aria-label="Catégorie" class="w-full" onchange="this.form.requestSubmit()">
                        <option value="">Toutes les catégories</option>
                        @foreach ($categories as $categorie)
                            <option value="{{ $categorie->slug }}" @selected(request('categorie') === $categorie->slug)>{{ $categorie->nom }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="champ-label text-xs">Niveau</span>
                    <select name="niveau" aria-label="Niveau" class="w-full" onchange="this.form.requestSubmit()">
                        <option value="">Tous les niveaux</option>
                        @foreach (\App\Models\Formation::NIVEAUX as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(request('niveau') === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="champ-label text-xs">Modalité</span>
                    <select name="modalite" aria-label="Modalité" class="w-full" onchange="this.form.requestSubmit()">
                        <option value="">Toutes les modalités</option>
                        @foreach (\App\Models\Formation::MODALITES as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(request('modalite') === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="champ-label text-xs">Public</span>
                    <select name="public" aria-label="Public" class="w-full" onchange="this.form.requestSubmit()">
                        <option value="">Tous les publics</option>
                        @foreach ($libellesPublic as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(request('public') === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="champ-label text-xs">Durée</span>
                    <select name="duree" aria-label="Durée" class="w-full" onchange="this.form.requestSubmit()">
                        <option value="">Toutes les durées</option>
                        @foreach ($libellesDuree as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(request('duree') === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <label class="flex items-center gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="dispo" value="1" @checked(request()->boolean('dispo')) onchange="this.form.requestSubmit()">
                    Seulement les formations avec une session ouverte à venir
                </label>
                <div class="flex gap-2">
                    <a href="{{ route('formations.index') }}" class="btn-fantome">Réinitialiser</a>
                    <button type="submit" class="btn-secondaire">Appliquer les filtres</button>
                </div>
            </div>
        </div>
    </form>

    @if ($pastilles)
        <div class="mt-4 flex flex-wrap items-center gap-2" aria-label="Filtres actifs">
            @foreach ($pastilles as $cle => $libelle)
                <a href="{{ route('formations.index', request()->except([$cle, 'page'])) }}"
                   class="pastille bg-marque-50 py-1 pl-3 pr-2 text-marque-800 ring-1 ring-inset ring-marque-200 hover:bg-marque-100"
                   aria-label="Retirer le filtre {{ $libelle }}">
                    {{ $libelle }} <x-icone nom="croix" class="h-3.5 w-3.5" />
                </a>
            @endforeach
            <a href="{{ route('formations.index') }}" class="ml-1 text-xs font-semibold text-slate-500 underline underline-offset-2 hover:text-marque-800">Tout effacer</a>
        </div>
    @endif

    @unless ($filtresActifs)
        <section class="mt-12">
            <h2 class="text-lg font-bold">Domaines de formation</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($categories->where('nb_formations', '>', 0) as $categorie)
                    <a href="{{ route('formations.index', ['categorie' => $categorie->slug]) }}"
                       class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-marque-300 hover:text-marque-900">
                        {{ $categorie->nom }} <span class="rounded-full bg-slate-100 px-2 text-xs text-slate-500">{{ $categorie->nb_formations }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        @if ($misesEnAvant->isNotEmpty())
            <section class="mt-12">
                <h2 class="flex items-center gap-2 text-lg font-bold"><x-icone nom="etoile" class="h-5 w-5 text-or-500" /> Formations à la une</h2>
                <div class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($misesEnAvant as $formation) @include('formations._carte') @endforeach
                </div>
            </section>
        @endif
    @endunless

    <section class="mt-12" aria-live="polite">
        <h2 class="text-lg font-bold">
            {{ $filtresActifs ? 'Résultats' : 'Toutes les formations' }}
            <span class="font-medium text-slate-400">({{ $formations->total() }})</span>
        </h2>

        @if ($formations->isEmpty())
            <div class="vide mt-5">
                <x-icone nom="recherche" class="mx-auto h-8 w-8 text-slate-300" />
                <p class="mt-3 font-semibold text-slate-700">Aucune formation ne correspond à votre recherche.</p>
                <p class="mt-1">Essayez d'autres mots-clés ou retirez un filtre.</p>
                <a href="{{ route('formations.index') }}" class="btn-secondaire mt-5">Voir toutes les formations</a>
            </div>
        @else
            <div class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($formations as $formation) @include('formations._carte') @endforeach
            </div>
            <div class="mt-10">{{ $formations->links() }}</div>
        @endif
    </section>
@endsection
