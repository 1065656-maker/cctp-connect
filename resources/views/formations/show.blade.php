@extends('layouts.public')

@section('title', $formation->titre.' — CCTP CONNECT')

@section('content')
    <a href="{{ route('formations.index') }}" class="text-sm text-blue-900 hover:underline">← Retour au catalogue</a>

    <article class="mt-4 rounded-lg bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <a href="{{ route('formations.index', ['categorie' => $formation->categorie->slug]) }}" class="text-xs font-semibold uppercase tracking-wide text-blue-700 hover:underline">{{ $formation->categorie->nom }}</a>
                <h1 class="mt-2 text-3xl font-bold text-blue-900">{{ $formation->titre }}</h1>
            </div>
            <div>@include('formations._bouton-candidature')</div>
        </div>

        @if ($formation->urlImage())
            <img src="{{ $formation->urlImage() }}" alt="" class="mt-6 max-h-72 w-full rounded object-cover">
        @endif

        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-5">
            <div><dt class="text-slate-500">Niveau</dt>
                <dd class="font-medium">{{ $formation->niveau ? \App\Models\Formation::NIVEAUX[$formation->niveau] : 'À confirmer' }}</dd></div>
            <div><dt class="text-slate-500">Public cible</dt>
                <dd class="font-medium">{{ \App\Models\Formation::PUBLICS[$formation->public_cible] }}</dd></div>
            <div><dt class="text-slate-500">Durée</dt>
                <dd class="font-medium">{{ $formation->duree_heures ? $formation->duree_heures.' heures' : 'À confirmer' }}</dd></div>
            <div><dt class="text-slate-500">Modalité</dt>
                <dd class="font-medium">{{ $formation->modalite ? \App\Models\Formation::MODALITES[$formation->modalite] : 'À confirmer' }}</dd></div>
            @if (! is_null($formation->cout))
                <div><dt class="text-slate-500">Coût</dt>
                    <dd class="font-medium">{{ number_format($formation->cout, 0, ',', ' ') }} FCFA</dd></div>
            @endif
        </dl>

        @foreach ([
            'description' => 'Description',
            'objectifs' => 'Objectifs pédagogiques',
            'programme' => 'Programme',
            'competences' => 'Compétences acquises',
            'prerequis' => 'Prérequis',
        ] as $champ => $titre)
            @if (filled($formation->$champ))
                <section class="mt-8">
                    <h2 class="text-xl font-semibold text-slate-900">{{ $titre }}</h2>
                    <p class="mt-2 leading-relaxed text-slate-700">{!! nl2br(e($formation->$champ)) !!}</p>
                </section>
            @endif
        @endforeach

        <section class="mt-10">
            <h2 class="text-xl font-semibold text-slate-900">Prochaines sessions</h2>
            <p class="mt-1 text-sm text-slate-500">Durée totale de la formation : <strong>{{ $formation->duree_heures ? $formation->duree_heures.' heures' : 'à confirmer' }}</strong></p>
            @forelse ($sessions as $session)
                @php $places = $session->placesRestantes(); $ouverte = $session->statut === 'ouverte' && $places > 0; @endphp
                <div class="mt-3 rounded border border-slate-200 p-4 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-medium">@if ($session->reference) {{ $session->reference }} · @endif Du {{ $session->date_debut->format('d/m/Y H:i') }} au {{ $session->date_fin->format('d/m/Y H:i') }}</span>
                        <span class="rounded px-2 py-1 text-xs font-medium {{ $ouverte ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-700' }}">{{ $ouverte ? 'Inscriptions ouvertes' : 'Complète' }}</span>
                    </div>
                    <p class="mt-1 text-slate-500">
                        Modalité : {{ $session->libelleModalite() }} ·
                        @if ($session->formateur) Formateur : {{ $session->formateur->user->name }} · @endif
                        @if ($session->salle) Lieu : {{ $session->salle->nom }} ·
                        @elseif ($session->lieu) Lieu : {{ $session->lieu }} · @endif
                        {{ $places }} place(s) restante(s) sur {{ $session->capacite_max }}
                    </p>
                    @if ($session->seances->isNotEmpty())
                        <details class="mt-2">
                            <summary class="cursor-pointer text-blue-900">{{ $session->seances->count() }} séance(s) · {{ \App\Models\Seance::formaterMinutes((int) $session->seances->sum('duree_minutes')) }} au total</summary>
                            <ul class="mt-2 list-disc pl-5 text-slate-600">
                                @foreach ($session->seances->sortBy(['date', 'heure_debut']) as $seance)
                                    <li>{{ $seance->jour()->format('d/m/Y') }}, {{ $seance->plage() }} ({{ \App\Models\Seance::formaterMinutes($seance->duree_minutes) }}){{ $seance->theme ? ' : '.$seance->theme : '' }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </div>
            @empty
                <p class="mt-3 rounded border border-dashed border-slate-300 p-4 text-sm text-slate-500">Aucune session ouverte pour le moment. Vous pouvez tout de même candidater : le Centre vous informera des prochaines dates.</p>
            @endforelse
        </section>

        <div class="mt-8 border-t border-slate-100 pt-6">@include('formations._bouton-candidature')</div>
    </article>
@endsection
