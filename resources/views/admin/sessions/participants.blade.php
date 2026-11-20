<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Participants : {{ $session->formation->titre }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif
            @error('inscription') <p class="rounded bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror

            <div class="rounded-lg bg-white p-5 shadow-sm text-sm">
                <p><span class="text-gray-500">Dates :</span> {{ $session->date_debut->format('d/m/Y H:i') }} → {{ $session->date_fin->format('d/m/Y H:i') }}</p>
                <p><span class="text-gray-500">Salle :</span> {{ $session->salle?->nom ?? '—' }} · <span class="text-gray-500">Formateur :</span> {{ $session->formateur?->user->name ?? '—' }}</p>
                <p><span class="text-gray-500">Places :</span> {{ $session->placesPrises() }} occupée(s) sur {{ $session->capacite_max }} · <span class="text-gray-500">Statut :</span> {{ $session->libelleStatut() }}</p>
            </div>

            @error('attestation') <p class="rounded bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror
            @if ($session->statut === 'terminee')
                <form method="POST" action="{{ route('admin.attestations.delivrer-tous', $session) }}">
                    @csrf
                    <button class="rounded bg-blue-900 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">Délivrer les attestations à tous les participants</button>
                </form>
            @else
                <p class="text-xs text-gray-500">Les attestations se délivrent quand la session est au statut « Terminée ».</p>
            @endif

            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600"><tr><th class="px-4 py-3">Nom</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Inscrit le</th><th class="px-4 py-3">Statut</th><th class="px-4 py-3">Attestation</th><th></th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($inscriptions as $inscription)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $inscription->user->name }}</td>
                                <td class="px-4 py-3">{{ $inscription->user->email }}</td>
                                <td class="px-4 py-3">{{ $inscription->inscrit_le->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">{{ ['confirmee' => 'Confirmée', 'annulee' => 'Annulée', 'terminee' => 'Terminée'][$inscription->statut] }}</td>
                                <td class="px-4 py-3">
                                    @if ($inscription->attestation)
                                        <span class="text-xs">{{ $inscription->attestation->numero }}
                                            @unless ($inscription->attestation->estValide()) <span class="text-red-600">(révoquée)</span> @endunless</span><br>
                                        <a href="{{ route('attestations.show', $inscription->attestation) }}" class="text-blue-900 hover:underline">Voir</a>
                                        @if ($inscription->attestation->estValide())
                                            <form method="POST" action="{{ route('admin.attestations.revoquer', $inscription->attestation) }}" class="inline" onsubmit="return confirm('Révoquer cette attestation ?')">
                                                @csrf @method('PATCH')
                                                <button class="ml-2 text-red-600 hover:underline">Révoquer</button>
                                            </form>
                                        @endif
                                    @elseif ($inscription->statut === 'confirmee' && $session->statut === 'terminee')
                                        <form method="POST" action="{{ route('admin.attestations.delivrer', $inscription) }}">
                                            @csrf
                                            <button class="text-blue-900 hover:underline">Délivrer</button>
                                        </form>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($inscription->statut === 'confirmee')
                                        <form method="POST" action="{{ route('admin.inscriptions.annuler', $inscription) }}" onsubmit="return confirm('Annuler cette inscription ?')">
                                            @csrf @method('PATCH')
                                            <button class="text-red-600 hover:underline">Annuler</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Aucun participant pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <a href="{{ route('admin.sessions.index') }}" class="inline-block text-sm text-blue-900 hover:underline">← Retour aux sessions</a>
        </div>
    </div>
</x-app-layout>
