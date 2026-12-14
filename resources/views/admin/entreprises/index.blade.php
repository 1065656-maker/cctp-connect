<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Demandes des entreprises</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            <form method="GET" class="flex flex-wrap gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Entreprise, responsable ou référence" class="rounded border-gray-300">
                <select name="statut" class="rounded border-gray-300">
                    <option value="">Tous les statuts</option>
                    @foreach (\App\Models\DemandeEntreprise::STATUTS as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(request('statut') === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
                <button class="rounded bg-gray-800 px-4 py-2 text-sm text-white">Filtrer</button>
            </form>

            @php $badges = ['nouvelle' => 'bg-blue-100 text-blue-900', 'en_cours' => 'bg-yellow-100 text-yellow-800', 'traitee' => 'bg-green-100 text-green-800']; @endphp
            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr><th class="px-4 py-3">Référence</th><th class="px-4 py-3">Entreprise</th><th class="px-4 py-3">Nature</th><th class="px-4 py-3">Domaine</th><th class="px-4 py-3">Participants</th><th class="px-4 py-3">Reçue le</th><th class="px-4 py-3">Statut</th><th></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($demandes as $demande)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $demande->reference }}</td>
                                <td class="px-4 py-3">{{ $demande->entreprise }}<br><span class="text-xs text-gray-500">{{ $demande->responsable }}</span></td>
                                <td class="px-4 py-3">{{ \App\Models\DemandeEntreprise::TYPES[$demande->type_demande] }}</td>
                                <td class="px-4 py-3">{{ $demande->domaine }}</td>
                                <td class="px-4 py-3">{{ $demande->nombre_participants }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $demande->created_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-3"><span class="rounded px-2 py-1 text-xs font-medium {{ $badges[$demande->statut] }}">{{ \App\Models\DemandeEntreprise::STATUTS[$demande->statut] }}</span></td>
                                <td class="px-4 py-3"><a href="{{ route('admin.entreprises.show', $demande) }}" class="text-blue-900 hover:underline">Ouvrir</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">Aucune demande pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $demandes->links() }}
        </div>
    </div>
</x-app-layout>
