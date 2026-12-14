<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Demande {{ $demande->reference }}</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">{{ $demande->entreprise }}</h3>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-500">Nature de la demande</dt><dd class="font-medium">{{ \App\Models\DemandeEntreprise::TYPES[$demande->type_demande] }}</dd></div>
                    <div><dt class="text-gray-500">Secteur d'activité</dt><dd class="font-medium">{{ $demande->secteur }}</dd></div>
                    <div><dt class="text-gray-500">Responsable</dt><dd class="font-medium">{{ $demande->responsable }}</dd></div>
                    <div><dt class="text-gray-500">Email</dt><dd class="font-medium"><a href="mailto:{{ $demande->email }}" class="text-blue-900 hover:underline">{{ $demande->email }}</a></dd></div>
                    <div><dt class="text-gray-500">Téléphone</dt><dd class="font-medium">{{ $demande->telephone }}</dd></div>
                    <div><dt class="text-gray-500">Domaine souhaité</dt><dd class="font-medium">{{ $demande->domaine }}</dd></div>
                    <div><dt class="text-gray-500">Participants</dt><dd class="font-medium">{{ $demande->nombre_participants }}</dd></div>
                    <div><dt class="text-gray-500">Modalité</dt><dd class="font-medium">{{ \App\Models\DemandeEntreprise::MODALITES[$demande->modalite] }}</dd></div>
                    <div><dt class="text-gray-500">Reçue le</dt><dd class="font-medium">{{ $demande->created_at->format('d/m/Y H:i') }}</dd></div>
                    <div><dt class="text-gray-500">Consentement donné le</dt><dd class="font-medium">{{ $demande->consentement_le->format('d/m/Y H:i') }}</dd></div>
                </dl>
                <h4 class="mt-5 text-sm font-semibold text-gray-700">Objectifs recherchés</h4>
                <p class="mt-1 whitespace-pre-line text-sm text-gray-700">{{ $demande->objectifs }}</p>
                @if (filled($demande->message))
                    <h4 class="mt-5 text-sm font-semibold text-gray-700">Message complémentaire</h4>
                    <p class="mt-1 whitespace-pre-line text-sm text-gray-700">{{ $demande->message }}</p>
                @endif
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Traitement</h3>
                @error('statut') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                <form method="POST" action="{{ route('admin.entreprises.update', $demande) }}" class="mt-3 space-y-3">
                    @csrf @method('PUT')
                    <select name="statut" class="rounded border-gray-300">
                        @foreach (\App\Models\DemandeEntreprise::STATUTS as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected($demande->statut === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                    <div>
                        <label class="block text-sm text-gray-600">Notes internes (jamais visibles du demandeur)</label>
                        <textarea name="notes_internes" rows="4" class="mt-1 w-full rounded border-gray-300">{{ old('notes_internes', $demande->notes_internes) }}</textarea>
                    </div>
                    <button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Enregistrer</button>
                </form>
            </section>

            <a href="{{ route('admin.entreprises.index') }}" class="inline-block text-sm text-blue-900 hover:underline">← Retour à la liste</a>
        </div>
    </div>
</x-app-layout>
