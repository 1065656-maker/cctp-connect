@php $session = $formation->prochaineSession; @endphp
<article class="carte-interactive group relative flex flex-col overflow-hidden {{ $formation->mise_en_avant ? 'ring-1 ring-or-300/70' : '' }}">
    @if ($formation->urlImage())
        <img src="{{ $formation->urlImage() }}" alt="" loading="lazy" class="h-40 w-full object-cover transition duration-300 group-hover:scale-[1.02]">
    @else
        <div class="fond-motif relative h-2 w-full" aria-hidden="true"></div>
    @endif

    <div class="flex flex-1 flex-col p-6">
        <div class="flex items-center justify-between gap-2">
            <span class="truncate text-xs font-bold uppercase tracking-[0.12em] text-marque-600">{{ $formation->categorie->nom }}</span>
            @if ($formation->mise_en_avant)
                <span class="pastille shrink-0 bg-or-100 text-or-700"><x-icone nom="etoile" class="h-3.5 w-3.5" /> À la une</span>
            @endif
        </div>

        <h3 class="mt-3 text-lg font-bold leading-snug text-slate-900 group-hover:text-marque-800">
            <a href="{{ route('formations.show', $formation->slug) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $formation->titre }}</a>
        </h3>

        <div class="mt-3 flex flex-wrap gap-1.5">
            @if ($formation->niveau) <span class="etiquette">{{ \App\Models\Formation::NIVEAUX[$formation->niveau] }}</span> @endif
            @if ($formation->modalite) <span class="etiquette">{{ \App\Models\Formation::MODALITES[$formation->modalite] }}</span> @endif
            @if ($formation->duree_heures) <span class="etiquette"><x-icone nom="horloge" class="h-3.5 w-3.5" /> {{ $formation->duree_heures }} h</span> @endif
        </div>

        <p class="mt-4 flex-1 text-sm leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit($formation->description, 130) }}</p>

        <div class="mt-5 flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
            <p class="flex items-center gap-2 text-xs font-medium {{ $session ? 'text-emerald-700' : 'text-slate-400' }}">
                <span class="h-2 w-2 shrink-0 rounded-full {{ $session ? 'bg-emerald-500' : 'bg-slate-300' }}" aria-hidden="true"></span>
                @if ($session)
                    <span>Prochaine session : {{ $session->date_debut->format('d/m/Y') }} · {{ $session->placesRestantes() }} place(s)</span>
                @else
                    <span>Aucune session ouverte pour le moment</span>
                @endif
            </p>
            <span class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-marque-800" aria-hidden="true">Voir la fiche <x-icone nom="fleche-droite" class="h-4 w-4 transition group-hover:translate-x-0.5" /></span>
        </div>
    </div>
</article>
