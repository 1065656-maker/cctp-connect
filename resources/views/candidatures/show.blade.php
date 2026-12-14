<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Candidature : {{ $candidature->formation->titre }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('succes'))
                <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p>
            @endif
            @if ($errors->any())
                <div class="rounded bg-red-50 p-3 text-sm text-red-700">
                    @foreach ($errors->all() as $erreur) <p>{{ $erreur }}</p> @endforeach
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-sm text-gray-500">Numéro de dossier</p>
                        <p class="font-semibold">{{ $candidature->numero_dossier ?? 'Attribué à la soumission' }}</p>
                    </div>
                    <span class="rounded bg-blue-50 px-3 py-1 text-sm font-medium text-blue-900">{{ $candidature->libelleStatut() }}</span>
                </div>
                @if ($candidature->statut === 'complement')
                    <div class="mt-3 rounded bg-yellow-50 p-3 text-sm text-yellow-800">
                        <p>Un complément est demandé : mettez votre dossier à jour puis soumettez-le à nouveau.</p>
                        @if (filled($candidature->message_complement))
                            <p class="mt-2 whitespace-pre-line font-medium">{{ $candidature->message_complement }}</p>
                        @endif
                    </div>
                @endif
            </section>

            @if ($candidature->inscription)
                @php $laSession = $candidature->inscription->session; @endphp
                <section class="rounded-lg border border-green-200 bg-green-50 p-6">
                    <h3 class="font-semibold text-green-900">Votre session</h3>
                    <p class="mt-2 text-sm text-green-900">Du {{ $laSession->date_debut->format('d/m/Y H:i') }} au {{ $laSession->date_fin->format('d/m/Y H:i') }}
                        @if ($laSession->salle) — Lieu : {{ $laSession->salle->nom }} @endif</p>
                </section>
            @endif

            @if ($candidature->sessionSouhaitee && ! $candidature->estModifiable() && ! $candidature->inscription)
                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Session souhaitée</h3>
                    <p class="mt-2 text-sm text-gray-700">Du {{ $candidature->sessionSouhaitee->date_debut->format('d/m/Y') }} au {{ $candidature->sessionSouhaitee->date_fin->format('d/m/Y') }} ({{ $candidature->sessionSouhaitee->libelleModalite() }})</p>
                </section>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Lettre de motivation</h3>
                @if ($candidature->estModifiable())
                    <form method="POST" action="{{ route('candidatures.update', $candidature) }}" class="mt-3 space-y-3">
                        @csrf @method('PUT')
                        <div>
                            <label for="type_public" class="block text-sm font-medium text-gray-700">Vous êtes</label>
                            <select id="type_public" name="type_public" class="mt-1 rounded border-gray-300">
                                <option value="">Non précisé</option>
                                @foreach (['etudiant' => 'Étudiant(e)', 'professionnel' => 'Professionnel(le)', 'autre' => 'Autre'] as $valeur => $libelle)
                                    <option value="{{ $valeur }}" @selected(old('type_public', auth()->user()->type_public) === $valeur)>{{ $libelle }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($sessionsChoisissables->isNotEmpty() || $candidature->session_souhaitee_id)
                            <div>
                                <label for="session_souhaitee_id" class="block text-sm font-medium text-gray-700">Session souhaitée</label>
                                <select id="session_souhaitee_id" name="session_souhaitee_id" class="mt-1 w-full rounded border-gray-300">
                                    <option value="">{{ $sessionsChoisissables->isNotEmpty() ? 'Choisir une session…' : 'Aucune session disponible pour le moment' }}</option>
                                    @foreach ($sessionsChoisissables as $choix)
                                        <option value="{{ $choix->id }}" @selected((int) old('session_souhaitee_id', $candidature->session_souhaitee_id) === $choix->id)>
                                            Du {{ $choix->date_debut->format('d/m/Y') }} au {{ $choix->date_fin->format('d/m/Y') }} · {{ $choix->libelleModalite() }} · {{ $choix->placesRestantes() }} place(s)
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Seules les sessions ouvertes aux inscriptions et disposant de places sont proposées.</p>
                            </div>
                        @endif
                        <textarea name="motivation" rows="6" class="w-full rounded border-gray-300">{{ old('motivation', $candidature->motivation) }}</textarea>
                        <button class="rounded bg-gray-800 px-4 py-2 text-sm text-white">Enregistrer le brouillon</button>
                    </form>
                @else
                    <p class="mt-3 whitespace-pre-line text-gray-700">{{ $candidature->motivation }}</p>
                @endif
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Pièces justificatives</h3>
                <p class="mt-1 text-xs text-gray-500">Formats : PDF, JPG ou PNG, {{ round(config('candidature.taille_max_ko') / 1024) }} Mo maximum par fichier. Liste provisoire, à confirmer par le CCTP.</p>

                <ul class="mt-4 divide-y divide-gray-100">
                    @foreach ($pieces as $type => $piece)
                        @php $document = $candidature->documents->firstWhere('type', $type); @endphp
                        <li class="py-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-medium">{{ $piece['libelle'] }}
                                    <span class="text-xs {{ $piece['obligatoire'] ? 'text-red-600' : 'text-gray-400' }}">{{ $piece['obligatoire'] ? '(obligatoire)' : '(facultatif)' }}</span>
                                </span>
                                @if ($document)
                                    <span class="flex items-center gap-3 text-sm">
                                        <a href="{{ route('candidatures.documents.show', [$candidature, $document]) }}" class="text-blue-900 hover:underline">{{ $document->nom_original }}</a>
                                        @if ($candidature->estModifiable())
                                            <form method="POST" action="{{ route('candidatures.documents.destroy', [$candidature, $document]) }}">
                                                @csrf @method('DELETE')
                                                <button class="text-red-600 hover:underline">Supprimer</button>
                                            </form>
                                        @endif
                                    </span>
                                @else
                                    <span class="text-sm text-gray-400">Non fourni</span>
                                @endif
                            </div>

                            @if ($candidature->estModifiable())
                                <form method="POST" action="{{ route('candidatures.documents.store', $candidature) }}" enctype="multipart/form-data" class="mt-2 flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="type" value="{{ $type }}">
                                    <input type="file" name="fichier" accept=".pdf,.jpg,.jpeg,.png" data-max-octets="{{ config('candidature.taille_max_ko') * 1024 }}" required class="text-sm">
                                    <button class="rounded border border-gray-300 px-3 py-1 text-sm">{{ $document ? 'Remplacer' : 'Envoyer' }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            @if ($candidature->estModifiable())
                <form method="POST" action="{{ route('candidatures.soumettre', $candidature) }}">
                    @csrf
                    <button class="rounded bg-blue-900 px-6 py-3 font-semibold text-white hover:bg-blue-800">Soumettre ma candidature</button>
                    <p class="mt-2 text-xs text-gray-500">Après soumission, vous ne pourrez plus modifier votre dossier, sauf si un complément vous est demandé.</p>
                </form>
            @endif

            <a href="{{ route('candidatures.index') }}" class="inline-block text-sm text-blue-900 hover:underline">← Mes candidatures</a>
        </div>
    </div>
    <script>
        // Contrôle immédiat de la taille (confort uniquement : le serveur reste l'autorité).
        document.querySelectorAll('input[type=file][data-max-octets]').forEach(function (champ) {
            champ.addEventListener('change', function () {
                var fichier = champ.files[0];
                if (fichier && fichier.size > Number(champ.dataset.maxOctets)) {
                    alert('Ce fichier fait ' + (fichier.size / 1048576).toFixed(1).replace('.', ',') + ' Mo : la limite est de {{ round(config('candidature.taille_max_ko') / 1024) }} Mo.');
                    champ.value = '';
                }
            });
        });
    </script>
</x-app-layout>
