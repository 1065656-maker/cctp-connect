<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Gestion des sessions</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    <select name="formation" class="rounded border-gray-300">
                        <option value="">Toutes les formations</option>
                        @foreach ($formations as $formation)
                            <option value="{{ $formation->id }}" @selected((string) request('formation') === (string) $formation->id)>{{ $formation->titre }}</option>
                        @endforeach
                    </select>
                    <select name="statut" class="rounded border-gray-300">
                        <option value="">Tous les statuts</option>
                        @foreach (\App\Models\SessionFormation::STATUTS as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(request('statut') === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                    <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="avenir" value="1" @checked(request()->boolean('avenir')) class="rounded border-gray-300"> À venir</label>
                    <button class="rounded bg-gray-800 px-4 py-2 text-sm text-white">Filtrer</button>
                </form>
                <a href="{{ route('admin.sessions.create') }}" class="rounded bg-blue-900 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">+ Nouvelle session</a>
            </div>

            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr><th class="px-4 py-3">Formation</th><th class="px-4 py-3">Dates</th><th class="px-4 py-3">Formateur</th><th class="px-4 py-3">Salle</th><th class="px-4 py-3">Capacité</th><th class="px-4 py-3">Statut</th><th></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($sessions as $session)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $session->formation->titre }}<br><span class="text-xs font-normal text-gray-500">{{ $session->reference ?? '—' }} · {{ $session->libelleModalite() }}</span></td>
                                <td class="px-4 py-3">{{ $session->date_debut->format('d/m/Y H:i') }}<br><span class="text-xs text-gray-500">→ {{ $session->date_fin->format('d/m/Y H:i') }}</span></td>
                                <td class="px-4 py-3">{{ $session->formateur?->user->name ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $session->salle?->nom ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $session->capacite_max }}</td>
                                <td class="px-4 py-3"><span class="rounded bg-blue-50 px-2 py-1 text-xs font-medium text-blue-900">{{ $session->libelleStatut() }}</span></td>
                                <td class="px-4 py-3 whitespace-nowrap"><a href="{{ route('admin.sessions.edit', $session) }}" class="text-blue-900 hover:underline">Modifier</a> · <a href="{{ route('admin.sessions.participants', $session) }}" class="text-blue-900 hover:underline">Participants</a> · <a href="{{ route('admin.sessions.seances', $session) }}" class="text-blue-900 hover:underline">Séances ({{ $session->seances_count }})</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Aucune session.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $sessions->links() }}
        </div>
    </div>
</x-app-layout>
