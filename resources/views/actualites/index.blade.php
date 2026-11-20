@extends('layouts.public')

@section('title', 'Actualités — CCTP CONNECT')

@section('content')
    <h1 class="text-3xl font-bold text-blue-900">Actualités et événements</h1>

    <div class="mt-4 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('actualites.index') }}" class="rounded-full px-3 py-1 {{ request('type') ? 'bg-white text-slate-700' : 'bg-blue-900 text-white' }}">Tout</a>
        @foreach (\App\Models\Actualite::TYPES as $valeur => $libelle)
            <a href="{{ route('actualites.index', ['type' => $valeur]) }}" class="rounded-full px-3 py-1 {{ request('type') === $valeur ? 'bg-blue-900 text-white' : 'bg-white text-slate-700' }}">{{ $libelle }}</a>
        @endforeach
    </div>

    @if ($actualites->isEmpty())
        <p class="mt-8 rounded-lg bg-white p-8 text-center text-slate-500 shadow-sm">Aucune publication pour le moment.</p>
    @else
        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($actualites as $actualite)
                <article class="overflow-hidden rounded-lg bg-white shadow-sm">
                    @if ($actualite->urlImage())
                        <img src="{{ $actualite->urlImage() }}" alt="" class="h-40 w-full object-cover">
                    @endif
                    <div class="p-5">
                        <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">{{ $actualite->libelleType() }}</span>
                        <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $actualite->titre }}</h2>
                        <p class="mt-1 text-xs text-slate-400">{{ $actualite->publiee_le?->format('d/m/Y') }}</p>
                        <p class="mt-2 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($actualite->contenu, 140) }}</p>
                        <a href="{{ route('actualites.show', $actualite->slug) }}" class="mt-3 inline-block text-sm font-medium text-blue-900 hover:underline">Lire la suite →</a>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-8">{{ $actualites->links() }}</div>
    @endif
@endsection
