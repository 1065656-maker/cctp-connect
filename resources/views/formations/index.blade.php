@extends('layouts.public')

@section('title', 'Catalogue des formations — CCTP CONNECT')

@section('content')
    <h1 class="text-3xl font-bold text-blue-900">Catalogue des formations</h1>
    <p class="mt-1 text-slate-600">Trouvez la formation qui correspond à votre projet.</p>

    <form method="GET" action="{{ route('formations.index') }}" class="mt-6 space-y-3 rounded-lg bg-white p-4 shadow-sm">
        <div class="flex flex-col gap-2 sm:flex-row">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher une formation par son nom" aria-label="Rechercher une formation"
                   class="flex-1 rounded border-slate-300">
            <button type="submit" class="rounded bg-blue-900 px-6 py-2 font-medium text-white hover:bg-blue-800">Rechercher</button>
        </div>

        <details class="group" @if (collect(['categorie', 'niveau', 'modalite', 'public', 'duree', 'dispo'])->contains(fn ($k) => request()->filled($k))) open @endif>
            <summary class="cursor-pointer text-sm font-medium text-blue-900">Filtrer les résultats</summary>
            <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <select name="categorie" aria-label="Catégorie" class="rounded border-slate-300">
                    <option value="">Toutes les catégories</option>
                    @foreach ($categories as $categorie)
                        <option value="{{ $categorie->slug }}" @selected(request('categorie') === $categorie->slug)>{{ $categorie->nom }}</option>
                    @endforeach
                </select>
                <select name="niveau" aria-label="Niveau" class="rounded border-slate-300">
                    <option value="">Tous les niveaux</option>
                    @foreach (\App\Models\Formation::NIVEAUX as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(request('niveau') === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
                <select name="modalite" aria-label="Modalité" class="rounded border-slate-300">
                    <option value="">Toutes les modalités</option>
                    @foreach (\App\Models\Formation::MODALITES as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(request('modalite') === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
                <select name="public" aria-label="Public" class="rounded border-slate-300">
                    <option value="">Tous les publics</option>
                    <option value="etudiants" @selected(request('public') === 'etudiants')>Étudiants</option>
                    <option value="professionnels" @selected(request('public') === 'professionnels')>Professionnels</option>
                </select>
                <select name="duree" aria-label="Durée" class="rounded border-slate-300">
                    <option value="">Toutes les durées</option>
                    <option value="courte" @selected(request('duree') === 'courte')>Courte (20 h ou moins)</option>
                    <option value="moyenne" @selected(request('duree') === 'moyenne')>Moyenne (21 à 60 h)</option>
                    <option value="longue" @selected(request('duree') === 'longue')>Longue (plus de 60 h)</option>
                </select>
            </div>
            <label class="mt-3 flex items-center gap-2 text-sm">
                <input type="checkbox" name="dispo" value="1" @checked(request()->boolean('dispo')) class="rounded border-slate-300">
                Seulement les formations avec une session ouverte à venir
            </label>
            <div class="mt-3 flex gap-2">
                <button type="submit" class="rounded bg-blue-900 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">Appliquer les filtres</button>
                <a href="{{ route('formations.index') }}" class="rounded border border-slate-300 px-4 py-2 text-sm">Réinitialiser</a>
            </div>
        </details>
    </form>

    @unless ($filtresActifs)
        <section class="mt-8">
            <h2 class="text-xl font-semibold text-slate-900">Domaines de formation</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($categories->where('nb_formations', '>', 0) as $categorie)
                    <a href="{{ route('formations.index', ['categorie' => $categorie->slug]) }}" class="rounded-full bg-white px-4 py-2 text-sm text-slate-700 shadow-sm hover:bg-blue-50">
                        {{ $categorie->nom }} <span class="text-slate-400">({{ $categorie->nb_formations }})</span>
                    </a>
                @endforeach
            </div>
        </section>

        @if ($misesEnAvant->isNotEmpty())
            <section class="mt-8">
                <h2 class="text-xl font-semibold text-slate-900">Formations à la une</h2>
                <div class="mt-3 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($misesEnAvant as $formation) @include('formations._carte') @endforeach
                </div>
            </section>
        @endif
    @endunless

    <section class="mt-8">
        <h2 class="text-xl font-semibold text-slate-900">
            {{ $filtresActifs ? 'Résultats' : 'Toutes les formations' }}
            <span class="text-base font-normal text-slate-500">({{ $formations->total() }})</span>
        </h2>

        @if ($formations->isEmpty())
            <p class="mt-4 rounded-lg bg-white p-8 text-center text-slate-500 shadow-sm">
                Aucune formation ne correspond à votre recherche.
                <a href="{{ route('formations.index') }}" class="text-blue-900 underline">Voir toutes les formations</a>
            </p>
        @else
            <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($formations as $formation) @include('formations._carte') @endforeach
            </div>
            <div class="mt-8">{{ $formations->links() }}</div>
        @endif
    </section>
@endsection
