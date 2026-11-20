<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Journal des emails</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif
            @error('email') <p class="rounded bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror
            @if ($echoues > 0)
                <p class="rounded bg-yellow-50 p-3 text-sm text-yellow-800">{{ $echoues }} envoi(s) en échec : vérifiez la configuration d'envoi (SMTP) puis relancez-les.</p>
            @endif

            <form method="GET" class="flex gap-2">
                <select name="statut" class="rounded border-gray-300">
                    <option value="">Tous les envois</option>
                    @foreach (['envoye' => 'Envoyés', 'en_attente' => 'En attente', 'echoue' => 'Échoués'] as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(request('statut') === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
                <button class="rounded bg-gray-800 px-4 py-2 text-sm text-white">Filtrer</button>
            </form>

            @php $badges = ['envoye' => ['Envoyé', 'bg-green-100 text-green-800'], 'en_attente' => ['En attente', 'bg-yellow-100 text-yellow-800'], 'echoue' => ['Échoué', 'bg-red-100 text-red-800']]; @endphp
            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Destinataire</th><th class="px-4 py-3">Événement</th><th class="px-4 py-3">Dossier</th><th class="px-4 py-3">Envoi</th><th class="px-4 py-3">Essais</th><th class="px-4 py-3">Erreur</th><th></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($emails as $email)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $email->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">{{ $email->destinataire }}</td>
                                <td class="px-4 py-3">{{ $email->sujet }}</td>
                                <td class="px-4 py-3">{{ $email->candidature->numero_dossier ?? '—' }}</td>
                                <td class="px-4 py-3"><span class="rounded px-2 py-1 text-xs font-medium {{ $badges[$email->statut_envoi][1] }}">{{ $badges[$email->statut_envoi][0] }}</span></td>
                                <td class="px-4 py-3">{{ $email->tentatives }}</td>
                                <td class="px-4 py-3 text-xs text-red-700">{{ $email->erreur }}</td>
                                <td class="px-4 py-3">
                                    @if ($email->statut_envoi === 'echoue')
                                        @can('candidatures.decider')
                                            <form method="POST" action="{{ route('admin.emails.reessayer', $email) }}">
                                                @csrf
                                                <button class="text-blue-900 hover:underline">Réessayer</button>
                                            </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">Aucun email pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $emails->links() }}
            <p class="text-xs text-gray-500">Le journal conserve le destinataire, le sujet et le résultat de l'envoi, jamais le contenu des emails. Les entrées de plus de 12 mois sont supprimées par la commande <code>php artisan model:prune</code>.</p>
        </div>
    </div>
</x-app-layout>
