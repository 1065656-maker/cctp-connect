@extends('layouts.public')

@section('title', $actualite->titre.' — CCTP CONNECT')

@section('content')
    <a href="{{ route('actualites.index') }}" class="text-sm text-blue-900 hover:underline">← Toutes les actualités</a>

    <article class="mt-4 rounded-lg bg-white p-6 shadow-sm">
        <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">{{ $actualite->libelleType() }}</span>
        <h1 class="mt-2 text-3xl font-bold text-blue-900">{{ $actualite->titre }}</h1>
        <p class="mt-1 text-sm text-slate-500">Publié le {{ $actualite->publiee_le?->format('d/m/Y') }}</p>
        @if ($actualite->date_evenement)
            <p class="mt-2 rounded bg-blue-50 p-3 text-sm font-medium text-blue-900">Date : {{ $actualite->date_evenement->format('d/m/Y à H:i') }}</p>
        @endif
        @if ($actualite->urlImage())
            <img src="{{ $actualite->urlImage() }}" alt="" class="mt-4 max-h-96 w-full rounded object-cover">
        @endif
        <div class="mt-6 leading-relaxed text-slate-700">{!! nl2br(e($actualite->contenu)) !!}</div>
    </article>
@endsection
