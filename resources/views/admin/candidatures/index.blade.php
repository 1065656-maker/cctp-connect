<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Gestion des candidatures</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            <form method="GET" class="flex flex-wrap gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="N° de dossier, nom ou email" class="rounded border-gray-300">
                <select name="formation" class="rounded border-gray-300">
                    <option value="">Toutes les formations</option>
                    @foreach ($formations as $formation)
                        <option value="{{ $formation->id }}" @selected((string) request('formation') === (string) $formation->id)>{{ $formation->titre }}</option>
                    @endforeach
                </select>
                <select name="statut" class="rounded border-gray-300">
                    <option value="">Tous les statuts</option>
                    @foreach (\App\Models\Candidature::STATUTS as $valeur => $libelle)
                        @if ($valeur !== 'brouillon')
                            <option value="{{ $valeur }}" @selected(request('statut') === $valeur)>{{ $libelle }}</option>
                        @endif
                    @endforeach
                </select>
                <button class="rounded bg-gray-800 px-4 py-2 text-sm text-white">Filtrer</button>
            </form>

            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Dossier</th><th class="px-4 py-3">Candidat</th>
                            <th class="px-4 py-3">Formation</th><th class="px-4 py-3">Soumise le</th>
                            <th class="px-4 py-3">Statut</th><th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($candidatures as $candidature)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $candidature->numero_dossier }}</td>
                                <td class="px-4 py-3">{{ $candidature->user->name }}<br><span class="text-xs text-gray-500">{{ $candidature->user->email }}</span></td>
                                <td class="px-4 py-3">{{ $candidature->formation->titre }}</td>
                                <td class="px-4 py-3">{{ $candidature->soumise_le?->format('d/m/Y') }}</td>
                                <td class="px-4 py-3"><span class="rounded bg-blue-50 px-2 py-1 text-xs font-medium text-blue-900">{{ $candidature->libelleStatut() }}</span></td>
                                <td class="px-4 py-3"><a href="{{ route('admin.candidatures.show', $candidature) }}" class="text-blue-900 hover:underline">Examiner</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Aucune candidature soumise pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $candidatures->links() }}
        </div>
    </div>
</x-app-layout>
