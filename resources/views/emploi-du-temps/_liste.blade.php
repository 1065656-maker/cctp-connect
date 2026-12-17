{{-- Variables : $seances, $sansSeances, $passees, $routeIndex, $routeIcs, $participants (facultatif : espace formateur) --}}
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex gap-2 text-sm">
        <a href="{{ route($routeIndex) }}" class="rounded-full px-3 py-1 {{ $passees ? 'bg-white text-gray-700' : 'bg-blue-900 text-white' }}">À venir</a>
        <a href="{{ route($routeIndex, ['passees' => 1]) }}" class="rounded-full px-3 py-1 {{ $passees ? 'bg-blue-900 text-white' : 'bg-white text-gray-700' }}">Toutes (passées comprises)</a>
    </div>
    <a href="{{ route($routeIcs) }}" class="rounded border border-blue-900 px-4 py-2 text-sm font-medium text-blue-900 hover:bg-blue-50">Exporter vers mon agenda (.ics)</a>
</div>
<p class="mt-2 text-xs text-gray-500">Les horaires sont ceux du Centre.</p>

@if ($seances->isEmpty())
    <p class="mt-6 rounded-lg bg-white p-8 text-center text-gray-500 shadow-sm">
        {{ $passees ? 'Aucune séance programmée.' : 'Aucune séance à venir pour le moment.' }}
    </p>
@else
    @foreach ($seances->groupBy(fn ($s) => ucfirst($s->jour()->locale('fr')->translatedFormat('F Y'))) as $mois => $seancesDuMois)
        <h3 class="mt-6 text-lg font-semibold text-gray-900">{{ $mois }}</h3>
        <div class="mt-2 space-y-3">
            @foreach ($seancesDuMois as $seance)
                @php $session = $seance->session; $lieu = $session->salle?->nom ?? $session->lieu; @endphp
                <div class="rounded-lg bg-white p-4 shadow-sm {{ $seance->jour()->isPast() && ! $seance->jour()->isToday() ? 'opacity-60' : '' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-gray-900">{{ ucfirst($seance->jour()->locale('fr')->translatedFormat('l j F Y')) }} · {{ $seance->plage() }}</span>
                        <span class="rounded bg-blue-50 px-2 py-0.5 text-xs text-blue-900">{{ \App\Models\Seance::formaterMinutes($seance->duree_minutes) }}</span>
                    </div>
                    <p class="mt-1 text-sm text-gray-800">{{ $session->formation->titre }}@if ($seance->theme) <span class="text-gray-500"> — {{ $seance->theme }}</span>@endif</p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ $session->libelleModalite() }}
                        @if ($lieu) · {{ $lieu }} @endif
                        @if ($session->formateur) · Formateur : {{ $session->formateur->user->name }} @endif
                        @if (isset($participants)) · {{ $participants[$session->id] ?? 0 }} participant(s) @endif
                        @if ($session->reference) · {{ $session->reference }} @endif
                    </p>
                </div>
            @endforeach
        </div>
    @endforeach
@endif

@if ($sansSeances->isNotEmpty())
    <h3 class="mt-8 text-lg font-semibold text-gray-900">Dates à préciser</h3>
    <p class="text-xs text-gray-500">Ces sessions n'ont pas encore de séances programmées : seule leur période est connue.</p>
    <div class="mt-2 space-y-3">
        @foreach ($sansSeances as $session)
            <div class="rounded-lg border border-dashed border-gray-300 bg-white p-4 text-sm">
                <span class="font-medium">{{ $session->formation->titre }}</span>
                <span class="text-gray-500"> · du {{ $session->date_debut->format('d/m/Y') }} au {{ $session->date_fin->format('d/m/Y') }} · {{ $session->libelleModalite() }}</span>
            </div>
        @endforeach
    </div>
@endif
