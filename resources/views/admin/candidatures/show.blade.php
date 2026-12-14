<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Dossier {{ $candidature->numero_dossier }}</h2>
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
                    <h3 class="font-semibold text-gray-900">{{ $candidature->formation->titre }}</h3>
                    <span class="rounded bg-blue-50 px-3 py-1 text-sm font-medium text-blue-900">{{ $candidature->libelleStatut() }}</span>
                </div>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-500">Candidat</dt><dd class="font-medium">{{ $candidature->user->name }}</dd></div>
                    <div><dt class="text-gray-500">Email</dt><dd class="font-medium">{{ $candidature->user->email }}</dd></div>
                    <div><dt class="text-gray-500">Téléphone</dt><dd class="font-medium">{{ $candidature->user->telephone ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Profil</dt><dd class="font-medium">{{ $candidature->user->type_public ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Soumise le</dt><dd class="font-medium">{{ $candidature->soumise_le?->format('d/m/Y H:i') }}</dd></div>
                    <div><dt class="text-gray-500">Session souhaitée</dt><dd class="font-medium">@if ($candidature->sessionSouhaitee) Du {{ $candidature->sessionSouhaitee->date_debut->format('d/m/Y') }} au {{ $candidature->sessionSouhaitee->date_fin->format('d/m/Y') }} ({{ $candidature->sessionSouhaitee->libelleModalite() }}) @else <span class="font-normal text-gray-400">Aucune</span> @endif</dd></div>
                </dl>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Lettre de motivation</h3>
                <p class="mt-3 whitespace-pre-line text-gray-700">{{ $candidature->motivation }}</p>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Pièces justificatives</h3>
                <ul class="mt-3 divide-y divide-gray-100 text-sm">
                    @foreach ($pieces as $type => $piece)
                        @php $document = $candidature->documents->firstWhere('type', $type); @endphp
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <span>{{ $piece['libelle'] }} <span class="text-xs {{ $piece['obligatoire'] ? 'text-red-600' : 'text-gray-400' }}">{{ $piece['obligatoire'] ? '(obligatoire)' : '(facultatif)' }}</span></span>
                            @if ($document)
                                <a href="{{ route('candidatures.documents.show', [$candidature, $document]) }}" class="text-blue-900 hover:underline">{{ $document->nom_original }}</a>
                            @else
                                <span class="text-gray-400">Non fourni</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            @can('candidatures.decider')
                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Décision</h3>
                    @if (count($candidature->transitionsPossibles()) === 0)
                        <p class="mt-3 text-sm text-gray-500">Aucun autre changement de statut n'est possible pour ce dossier.</p>
                    @else
                        <form method="POST" action="{{ route('admin.candidatures.statut', $candidature) }}" class="mt-3 space-y-3">
                            @csrf @method('PATCH')
                            <select name="statut" required class="rounded border-gray-300">
                                @foreach ($candidature->transitionsPossibles() as $cible)
                                    <option value="{{ $cible }}">{{ \App\Models\Candidature::STATUTS[$cible] }}</option>
                                @endforeach
                            </select>
                            <div>
                                <label for="message_complement" class="block text-sm text-gray-600">Message au candidat (obligatoire pour une demande de complément)</label>
                                <textarea id="message_complement" name="message_complement" rows="3" class="mt-1 w-full rounded border-gray-300">{{ old('message_complement') }}</textarea>
                            </div>
                            <button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Appliquer et notifier le candidat</button>
                        </form>
                    @endif
                </section>

                @if ($candidature->statut === 'acceptee')
                    <section class="rounded-lg bg-white p-6 shadow-sm">
                        <h3 class="font-semibold text-gray-900">Inscription à une session</h3>
                        @error('session_id') <p class="mt-2 rounded bg-red-50 p-2 text-sm text-red-700">{{ $message }}</p> @enderror
                        @if ($sessionsDisponibles->isEmpty())
                            <p class="mt-3 text-sm text-gray-500">Aucune session ouverte avec des places disponibles pour cette formation. Créez ou ouvrez une session dans « Gérer les sessions ».</p>
                        @else
                            <form method="POST" action="{{ route('admin.candidatures.inscrire', $candidature) }}" class="mt-3 flex flex-wrap items-center gap-3">
                                @csrf
                                <select name="session_id" required class="rounded border-gray-300">
                                    @foreach ($sessionsDisponibles as $session)
                                        <option value="{{ $session->id }}" @selected((int) $candidature->session_souhaitee_id === $session->id)>Du {{ $session->date_debut->format('d/m/Y H:i') }} au {{ $session->date_fin->format('d/m/Y H:i') }} · {{ $session->libelleModalite() }} ({{ $session->placesRestantes() }} place(s) restante(s)){{ $session->placesRestantes() === 0 ? ' — complète' : '' }}</option>
                                    @endforeach
                                </select>
                                @if ($peutForcer)
                                    <label class="flex w-full items-center gap-2 text-sm text-gray-600"><input type="checkbox" name="forcer" value="1" class="rounded border-gray-300"> Inscrire même si la session est complète (décision administrative)</label>
                                @endif
                                <button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Inscrire le candidat</button>
                            </form>
                        @endif
                    </section>
                @elseif ($candidature->statut === 'inscription_confirmee' && $candidature->inscription)
                    <section class="rounded-lg bg-white p-6 shadow-sm">
                        <h3 class="font-semibold text-gray-900">Inscription</h3>
                        <p class="mt-2 text-sm text-gray-700">Inscrit à la session du {{ $candidature->inscription->session->date_debut->format('d/m/Y H:i') }}.
                            <a href="{{ route('admin.sessions.participants', $candidature->inscription->session) }}" class="text-blue-900 hover:underline">Voir les participants</a></p>
                    </section>
                @endif

                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Observations internes <span class="text-xs font-normal text-gray-500">(jamais visibles du candidat)</span></h3>
                    <form method="POST" action="{{ route('admin.candidatures.observations', $candidature) }}" class="mt-3 space-y-3">
                        @csrf @method('PUT')
                        <textarea name="observations_internes" rows="4" class="w-full rounded border-gray-300">{{ old('observations_internes', $candidature->observations_internes) }}</textarea>
                        <button class="rounded bg-gray-800 px-4 py-2 text-sm text-white">Enregistrer</button>
                    </form>
                </section>
            @endcan

            <a href="{{ route('admin.candidatures.index') }}" class="inline-block text-sm text-blue-900 hover:underline">← Retour à la liste</a>
        </div>
    </div>
</x-app-layout>
