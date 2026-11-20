@extends('layouts.public')

@section('title', 'Calendrier — CCTP CONNECT')

@section('content')
    <h1 class="text-3xl font-bold text-blue-900">Calendrier des formations</h1>
    <p class="mt-2 text-slate-600">Sessions ouvertes aux inscriptions, puis conférences, ateliers, séminaires et événements du Centre.</p>

    @forelse ($sessionsParMois as $mois => $sessions)
        <h2 class="mt-8 text-xl font-semibold text-slate-900">{{ $mois }}</h2>
        <div class="mt-3 space-y-3">
            @foreach ($sessions as $session)
                <a href="{{ route('formations.show', $session->formation->slug) }}" class="block rounded-lg bg-white p-4 shadow-sm hover:shadow">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-slate-900">{{ $session->formation->titre }}</span>
                        <span class="text-sm text-slate-500">{{ $session->date_debut->format('d/m/Y H:i') }} → {{ $session->date_fin->format('d/m/Y H:i') }}</span>
                    </div>
                    @if ($session->salle) <p class="mt-1 text-sm text-slate-500">Lieu : {{ $session->salle->nom }}</p> @endif
                </a>
            @endforeach
        </div>
    @empty
        <p class="mt-8 rounded-lg bg-white p-8 text-center text-slate-500 shadow-sm">Aucune session ouverte pour le moment.</p>
    @endforelse

    <h2 class="mt-12 text-xl font-semibold text-slate-900">Conférences, ateliers et événements</h2>
    <div class="mt-3 space-y-3">
        @forelse ($evenements as $evenement)
            <a href="{{ route('actualites.show', $evenement->slug) }}" class="block rounded-lg bg-white p-4 shadow-sm hover:shadow">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold text-slate-900">{{ $evenement->titre }}</span>
                    <span class="text-sm text-slate-500">{{ $evenement->libelleType() }} · {{ $evenement->date_evenement->format('d/m/Y H:i') }}</span>
                </div>
            </a>
        @empty
            <p class="rounded-lg bg-white p-6 text-center text-slate-500 shadow-sm">Aucun événement à venir pour le moment.</p>
        @endforelse
    </div>
@endsection
