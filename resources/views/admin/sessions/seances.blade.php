<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Séances : {{ $session->reference ?? 'session' }} · {{ $session->formation->titre }}</h2>
    </x-slot>

    @php
        $reste = $total !== null ? $total - $programmees : null;
        $etat = $reste === null ? ['Durée de la formation non renseignée', 'bg-yellow-50 text-yellow-800']
            : ($reste === 0 ? ['Calendrier complet : toutes les heures sont programmées', 'bg-green-50 text-green-800']
            : ($reste > 0 ? ['Il reste '.\App\Models\Seance::formaterMinutes($reste).' à programmer', 'bg-yellow-50 text-yellow-800']
            : ['Les séances dépassent la durée de la formation de '.\App\Models\Seance::formaterMinutes(-$reste), 'bg-red-50 text-red-700']));
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif
            @if ($errors->any())
                <div class="rounded bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $erreur) <p>{{ $erreur }}</p> @endforeach</div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <div class="grid gap-4 text-sm sm:grid-cols-3">
                    <div><p class="text-gray-500">Durée totale de la formation</p>
                        <p class="text-2xl font-bold text-blue-900">{{ $total !== null ? \App\Models\Seance::formaterMinutes($total) : '—' }}</p></div>
                    <div><p class="text-gray-500">Heures programmées (séances)</p>
                        <p class="text-2xl font-bold text-blue-900">{{ \App\Models\Seance::formaterMinutes($programmees) }}</p>
                        <p class="text-xs text-gray-500">{{ $seances->count() }} séance(s)</p></div>
                    <div><p class="text-gray-500">Période de la session</p>
                        <p class="font-semibold">Du {{ $session->date_debut->format('d/m/Y') }} au {{ $session->date_fin->format('d/m/Y') }}</p></div>
                </div>
                <p class="mt-4 rounded p-3 text-sm font-medium {{ $etat[1] }}">{{ $etat[0] }}</p>
                <p class="mt-3 text-xs text-gray-500">Trois notions distinctes : la <strong>durée totale</strong> de la formation (par exemple 20 h), la <strong>durée d'une séance</strong> (par exemple 4 h) et la <strong>période</strong> de la session (du 1er au 5 décembre).</p>
            </section>

            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Ajouter une séance</h3>
                    <form method="POST" action="{{ route('admin.seances.store', $session) }}" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium">Date *</label>
                            <input type="date" name="date" required value="{{ old('date') }}" min="{{ $session->date_debut->toDateString() }}" max="{{ $session->date_fin->toDateString() }}" class="mt-1 w-full rounded border-gray-300">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="block text-sm font-medium">Heure de début *</label>
                                <input type="time" name="heure_debut" required value="{{ old('heure_debut') }}" class="mt-1 w-full rounded border-gray-300"></div>
                            <div><label class="block text-sm font-medium">Heure de fin *</label>
                                <input type="time" name="heure_fin" required value="{{ old('heure_fin') }}" class="mt-1 w-full rounded border-gray-300"></div>
                        </div>
                        <div><label class="block text-sm font-medium">Thème (facultatif)</label>
                            <input name="theme" value="{{ old('theme') }}" class="mt-1 w-full rounded border-gray-300"></div>
                        <button class="rounded bg-blue-900 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">Ajouter la séance</button>
                    </form>
                </section>

                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Répartir automatiquement</h3>
                    <p class="mt-1 text-xs text-gray-500">Une séance par jour choisi sur toute la période, jusqu'à atteindre la durée de la formation.</p>
                    <form method="POST" action="{{ route('admin.seances.generer', $session) }}" class="mt-3 space-y-3">
                        @csrf
                        <div class="flex flex-wrap gap-3 text-sm">
                            @foreach ([1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'] as $num => $nom)
                                <label class="flex items-center gap-1"><input type="checkbox" name="jours[]" value="{{ $num }}" class="rounded border-gray-300"> {{ $nom }}</label>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="block text-sm font-medium">Heure de début *</label>
                                <input type="time" name="heure_debut" required class="mt-1 w-full rounded border-gray-300"></div>
                            <div><label class="block text-sm font-medium">Heure de fin *</label>
                                <input type="time" name="heure_fin" required class="mt-1 w-full rounded border-gray-300"></div>
                        </div>
                        <button class="rounded bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Générer les séances</button>
                    </form>
                </section>
            </div>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Séances programmées</h3>
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="text-left text-gray-600"><tr><th class="py-2 pr-4">Date</th><th class="py-2 pr-4">Horaire</th><th class="py-2 pr-4">Durée</th><th class="py-2 pr-4">Thème</th><th></th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($seances as $seance)
                                <tr>
                                    <td class="py-2 pr-4">{{ $seance->jour()->format('d/m/Y') }}</td>
                                    <td class="py-2 pr-4">{{ $seance->plage() }}</td>
                                    <td class="py-2 pr-4">{{ \App\Models\Seance::formaterMinutes($seance->duree_minutes) }}</td>
                                    <td class="py-2 pr-4">{{ $seance->theme ?? '—' }}</td>
                                    <td class="py-2">
                                        <form method="POST" action="{{ route('admin.seances.destroy', [$session, $seance]) }}" onsubmit="return confirm('Supprimer cette séance ?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-6 text-center text-gray-500">Aucune séance programmée pour le moment.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <a href="{{ route('admin.sessions.index') }}" class="inline-block text-sm text-blue-900 hover:underline">← Retour aux sessions</a>
        </div>
    </div>
</x-app-layout>
