@extends('layouts.public')

@section('title', 'Documents à télécharger — CCTP CONNECT')

@section('content')
    <h1 class="text-3xl font-bold text-blue-900">Documents à télécharger</h1>

    <div class="mt-6 space-y-3">
        @forelse ($documents as $document)
            <a href="{{ route('documents.telecharger', $document) }}" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white p-4 shadow-sm hover:shadow">
                <span>
                    <span class="font-semibold text-slate-900">{{ $document->titre }}</span>
                    @if ($document->description) <span class="block text-sm text-slate-500">{{ $document->description }}</span> @endif
                </span>
                <span class="text-sm text-blue-900">Télécharger ({{ $document->extension() }}, {{ $document->tailleLisible() }})</span>
            </a>
        @empty
            <p class="rounded-lg bg-white p-8 text-center text-slate-500 shadow-sm">Aucun document disponible pour le moment.</p>
        @endforelse
    </div>
@endsection
