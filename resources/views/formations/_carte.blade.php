@php $session = $formation->prochaineSession; @endphp
<article class="flex flex-col rounded-lg bg-white p-5 shadow-sm {{ $formation->mise_en_avant ? 'ring-2 ring-blue-200' : '' }}">
    @if ($formation->urlImage())
        <img src="{{ $formation->urlImage() }}" alt="" class="-mx-5 -mt-5 mb-4 h-36 w-[calc(100%+2.5rem)] max-w-none rounded-t-lg object-cover">
    @endif
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">{{ $formation->categorie->nom }}</span>
        @if ($formation->mise_en_avant)
            <span class="rounded bg-blue-900 px-2 py-0.5 text-xs font-medium text-white">À la une</span>
        @endif
    </div>
    <h2 class="mt-2 text-lg font-semibold text-slate-900">{{ $formation->titre }}</h2>

    <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
        @if ($formation->niveau) <span class="rounded bg-slate-100 px-2 py-1 text-slate-700">{{ \App\Models\Formation::NIVEAUX[$formation->niveau] }}</span> @endif
        @if ($formation->modalite) <span class="rounded bg-slate-100 px-2 py-1 text-slate-700">{{ \App\Models\Formation::MODALITES[$formation->modalite] }}</span> @endif
        @if ($formation->duree_heures) <span class="rounded bg-slate-100 px-2 py-1 text-slate-700">{{ $formation->duree_heures }} h</span> @endif
    </div>

    <p class="mt-3 flex-1 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($formation->description, 130) }}</p>

    <p class="mt-3 text-sm {{ $session ? 'text-green-800' : 'text-slate-400' }}">
        @if ($session)
            Prochaine session : {{ $session->date_debut->format('d/m/Y') }} · {{ $session->placesRestantes() }} place(s)
        @else
            Aucune session ouverte pour le moment
        @endif
    </p>

    <a href="{{ route('formations.show', $formation->slug) }}" class="mt-4 inline-block rounded border border-blue-900 px-4 py-2 text-center text-sm font-medium text-blue-900 hover:bg-blue-50">Voir la fiche</a>
</article>
