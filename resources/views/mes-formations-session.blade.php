<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $session->formation->titre }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-lg bg-white p-6 shadow-sm text-sm">
                <p>Du {{ $session->date_debut->format('d/m/Y H:i') }} au {{ $session->date_fin->format('d/m/Y H:i') }}</p>
                @if ($session->salle) <p class="text-gray-600">Lieu : {{ $session->salle->nom }}</p> @endif
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Calendrier des séances</h3>
                <ul class="mt-3 divide-y divide-gray-100 text-sm">
                    @forelse ($seances as $seance)
                        <li class="py-2">{{ $seance->jour()->format('d/m/Y') }} · {{ $seance->plage() }} ({{ \App\Models\Seance::formaterMinutes($seance->duree_minutes) }}){{ $seance->theme ? ' : '.$seance->theme : '' }}</li>
                    @empty
                        <li class="py-2 text-gray-500">Aucune séance programmée pour le moment. La session a lieu du {{ $session->date_debut->format('d/m/Y') }} au {{ $session->date_fin->format('d/m/Y') }}.</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Annonces du formateur</h3>
                @forelse ($annonces as $annonce)
                    <article class="mt-3 border-l-4 border-blue-900 pl-4">
                        <p class="font-medium">{{ $annonce->titre }} <span class="text-xs font-normal text-gray-400">— {{ $annonce->created_at->format('d/m/Y H:i') }}</span></p>
                        <p class="mt-1 text-sm text-gray-700">{!! nl2br(e($annonce->contenu)) !!}</p>
                    </article>
                @empty
                    <p class="mt-3 text-sm text-gray-500">Aucune annonce pour le moment.</p>
                @endforelse
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Supports pédagogiques</h3>
                <ul class="mt-3 divide-y divide-gray-100 text-sm">
                    @forelse ($supports as $support)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <span class="font-medium">{{ $support->titre }}</span>
                            <a href="{{ route('supports.telecharger', [$session, $support]) }}" class="text-blue-900 hover:underline">Télécharger ({{ $support->nom_original }})</a>
                        </li>
                    @empty
                        <li class="py-3 text-gray-500">Aucun support publié pour le moment.</li>
                    @endforelse
                </ul>
            </section>

            <a href="{{ route('mes-formations') }}" class="inline-block text-sm text-blue-900 hover:underline">← Mes formations</a>
        </div>
    </div>
</x-app-layout>
