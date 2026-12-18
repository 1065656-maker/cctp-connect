@extends('layouts.public')

@section('title', $formation->titre.' — CCTP CONNECT')
@section('description', \Illuminate\Support\Str::limit(strip_tags($formation->description), 155))

@section('content')
    <nav aria-label="Fil d'Ariane" class="flex flex-wrap items-center gap-1.5 text-sm text-slate-500">
        <a href="{{ route('formations.index') }}" class="inline-flex items-center gap-1 font-semibold text-marque-800 hover:text-marque-950"><x-icone nom="fleche-gauche" class="h-4 w-4" /> Retour au catalogue</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('formations.index', ['categorie' => $formation->categorie->slug]) }}" class="hover:text-marque-800">{{ $formation->categorie->nom }}</a>
    </nav>

    <div class="mt-6 grid gap-10 lg:grid-cols-12">
        <article class="min-w-0 lg:col-span-8">
            <header>
                <a href="{{ route('formations.index', ['categorie' => $formation->categorie->slug]) }}" class="text-xs font-bold uppercase tracking-[0.14em] text-marque-600 hover:underline">{{ $formation->categorie->nom }}</a>
                <h1 class="mt-3 text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl">{{ $formation->titre }}</h1>
                @if ($formation->mise_en_avant)
                    <span class="pastille mt-4 bg-or-100 text-or-700"><x-icone nom="etoile" class="h-3.5 w-3.5" /> Formation à la une</span>
                @endif
                {{-- Sur mobile, l'encart d'action est en bas de page : on propose aussi le bouton tout de suite --}}
                <div class="mt-6 lg:hidden">@include('formations._bouton-candidature')</div>
            </header>

            @if ($formation->urlImage())
                <img src="{{ $formation->urlImage() }}" alt="" class="mt-8 max-h-80 w-full rounded-2xl object-cover">
            @endif

            {{-- Repères clés --}}
            <dl class="mt-8 grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-3 {{ is_null($formation->cout) ? 'lg:grid-cols-4' : 'lg:grid-cols-5' }}">
                @php
                    $reperes = [
                        ['diplome', 'Niveau', $formation->niveau ? \App\Models\Formation::NIVEAUX[$formation->niveau] : 'À confirmer'],
                        ['utilisateurs', 'Public cible', \App\Models\Formation::PUBLICS[$formation->public_cible]],
                        ['horloge', 'Durée', $formation->duree_heures ? $formation->duree_heures.' heures' : 'À confirmer'],
                        ['lieu', 'Modalité', $formation->modalite ? \App\Models\Formation::MODALITES[$formation->modalite] : 'À confirmer'],
                    ];
                    if (! is_null($formation->cout)) {
                        $reperes[] = ['document', 'Coût', number_format($formation->cout, 0, ',', ' ').' FCFA'];
                    }
                @endphp
                @foreach ($reperes as [$icone, $libelle, $valeur])
                    <div class="bg-white p-4">
                        <dt class="flex items-center gap-1.5 text-xs font-semibold text-slate-500"><x-icone :nom="$icone" class="h-4 w-4 text-or-500" /> {{ $libelle }}</dt>
                        <dd class="mt-1 font-bold text-slate-900">{{ $valeur }}</dd>
                    </div>
                @endforeach
            </dl>

            @foreach ([
                'description' => 'Description',
                'objectifs' => 'Objectifs pédagogiques',
                'programme' => 'Programme',
                'competences' => 'Compétences acquises',
                'prerequis' => 'Prérequis',
            ] as $champ => $titre)
                @if (filled($formation->$champ))
                    <section class="mt-10">
                        <h2 class="text-xl font-bold">{{ $titre }}</h2>
                        @php $lignes = collect(preg_split('/\r\n|\r|\n/', trim($formation->$champ)))->map(fn ($l) => trim($l))->filter(); @endphp
                        @if (in_array($champ, ['objectifs', 'programme', 'competences']) && $lignes->count() > 1)
                            {{-- Une ligne = un point : beaucoup plus lisible qu'un bloc de texte --}}
                            <ul class="mt-4 space-y-2.5">
                                @foreach ($lignes as $ligne)
                                    <li class="flex gap-3 text-slate-700">
                                        <span class="mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-marque-50 text-marque-700"><x-icone nom="coche" class="h-3.5 w-3.5" /></span>
                                        <span class="leading-relaxed">{{ ltrim($ligne, "-•* \t") }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-3 leading-relaxed text-slate-700">{!! nl2br(e($formation->$champ)) !!}</p>
                        @endif
                    </section>
                @endif
            @endforeach

            <section class="mt-12" id="sessions">
                <h2 class="text-xl font-bold">Prochaines sessions</h2>
                <p class="mt-1 text-sm text-slate-500">Durée totale de la formation : <strong class="text-slate-700">{{ $formation->duree_heures ? $formation->duree_heures.' heures' : 'à confirmer' }}</strong></p>
                <div class="mt-5 space-y-3">
                    @forelse ($sessions as $session)
                        @php $places = $session->placesRestantes(); $ouverte = $session->statut === 'ouverte' && $places > 0; @endphp
                        <div class="carte p-5 text-sm">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    @if ($session->reference) <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $session->reference }}</p> @endif
                                    <p class="mt-0.5 font-bold text-slate-900">Du {{ $session->date_debut->format('d/m/Y H:i') }} au {{ $session->date_fin->format('d/m/Y H:i') }}</p>
                                </div>
                                <span class="pastille {{ $ouverte ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200' : 'bg-slate-100 text-slate-600' }}">{{ $ouverte ? 'Inscriptions ouvertes' : 'Complète' }}</span>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1.5 text-slate-600">
                                <span class="inline-flex items-center gap-1.5"><x-icone nom="lieu" class="h-4 w-4 text-slate-400" /> Modalité : {{ $session->libelleModalite() }}</span>
                                @if ($session->formateur) <span class="inline-flex items-center gap-1.5"><x-icone nom="utilisateur" class="h-4 w-4 text-slate-400" /> Formateur : {{ $session->formateur->user->name }}</span> @endif
                                @if ($session->salle) <span class="inline-flex items-center gap-1.5"><x-icone nom="salle" class="h-4 w-4 text-slate-400" /> Lieu : {{ $session->salle->nom }}</span>
                                @elseif ($session->lieu) <span class="inline-flex items-center gap-1.5"><x-icone nom="salle" class="h-4 w-4 text-slate-400" /> Lieu : {{ $session->lieu }}</span> @endif
                            </div>
                            {{-- Jauge de remplissage --}}
                            @php $remplissage = $session->capacite_max > 0 ? round(100 * ($session->capacite_max - $places) / $session->capacite_max) : 100; @endphp
                            <div class="mt-4">
                                <div class="h-1.5 overflow-hidden rounded-full bg-slate-100" role="presentation">
                                    <div class="h-full rounded-full {{ $places <= 3 ? 'bg-orange-400' : 'bg-emerald-500' }}" style="width: {{ $remplissage }}%"></div>
                                </div>
                                <p class="mt-1.5 text-xs font-medium {{ $places <= 3 && $places > 0 ? 'text-orange-700' : 'text-slate-500' }}">{{ $places }} place(s) restante(s) sur {{ $session->capacite_max }}</p>
                            </div>
                            @if ($session->seances->isNotEmpty())
                                <details class="group mt-4 rounded-xl bg-slate-50 px-4 py-3">
                                    <summary class="flex cursor-pointer list-none items-center justify-between font-semibold text-marque-800">
                                        {{ $session->seances->count() }} séance(s) · {{ \App\Models\Seance::formaterMinutes((int) $session->seances->sum('duree_minutes')) }} au total
                                        <x-icone nom="chevron-bas" class="h-4 w-4 transition group-open:rotate-180" />
                                    </summary>
                                    <ul class="mt-3 space-y-1.5 text-slate-600">
                                        @foreach ($session->seances->sortBy(['date', 'heure_debut']) as $seance)
                                            <li class="flex gap-2"><span class="font-semibold text-slate-700">{{ $seance->jour()->format('d/m/Y') }}</span> {{ $seance->plage() }} ({{ \App\Models\Seance::formaterMinutes($seance->duree_minutes) }}){{ $seance->theme ? ' : '.$seance->theme : '' }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </div>
                    @empty
                        <p class="vide text-left">Aucune session ouverte pour le moment. Vous pouvez tout de même candidater : le Centre vous informera des prochaines dates.</p>
                    @endforelse
                </div>
            </section>
        </article>

        {{-- Encart d'action, toujours visible sur grand écran --}}
        <aside class="lg:col-span-4">
            <div class="carte p-6 lg:sticky lg:top-24">
                @php $premiere = $sessions->first(fn ($s) => $s->statut === 'ouverte' && $s->placesRestantes() > 0); @endphp
                <p class="text-sm font-semibold text-slate-500">{{ $premiere ? 'Prochaine rentrée' : 'Candidature' }}</p>
                @if ($premiere)
                    <p class="mt-1 text-2xl font-extrabold text-marque-900">{{ $premiere->date_debut->locale('fr')->isoFormat('D MMMM YYYY') }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $premiere->libelleModalite() }} · {{ $premiere->placesRestantes() }} place(s)</p>
                @else
                    <p class="mt-1 text-sm text-slate-600">Déposez votre dossier : le Centre vous préviendra dès l'ouverture d'une session.</p>
                @endif

                <div class="mt-6">@include('formations._bouton-candidature')</div>

                <ul class="mt-6 space-y-3 border-t border-slate-100 pt-5 text-sm text-slate-600">
                    <li class="flex gap-2.5"><x-icone nom="coche" class="h-5 w-5 text-emerald-600" /> Dossier 100 % en ligne</li>
                    <li class="flex gap-2.5"><x-icone nom="coche" class="h-5 w-5 text-emerald-600" /> Suivi de votre candidature en temps réel</li>
                    <li class="flex gap-2.5"><x-icone nom="coche" class="h-5 w-5 text-emerald-600" /> Attestation vérifiable en ligne</li>
                </ul>
                @if ($sessions->isNotEmpty())
                    <a href="#sessions" class="lien-fleche mt-5">Voir toutes les sessions <x-icone nom="fleche-droite" class="h-4 w-4" /></a>
                @endif
            </div>
        </aside>
    </div>
@endsection
