<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $utilisateur->name }}</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif
            @if ($errors->any())
                <div class="rounded bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $erreur) <p>{{ $erreur }}</p> @endforeach</div>
            @endif
            @if ($estSoiMeme)
                <p class="rounded bg-yellow-50 p-3 text-sm text-yellow-800">Vous consultez votre propre compte : pour éviter tout verrouillage accidentel, modifiez-le depuis la page « Profil ».</p>
            @elseif (! $peutGerer)
                <p class="rounded bg-yellow-50 p-3 text-sm text-yellow-800">Ce compte est protégé : seul un super administrateur peut le modifier.</p>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        @foreach ($utilisateur->roles as $role) <span class="mr-1 rounded bg-blue-50 px-2 py-0.5 text-xs text-blue-900">{{ $role->libelle }}</span> @endforeach
                        @if ($utilisateur->roles->isEmpty()) <span class="text-xs text-gray-400">Aucun rôle</span> @endif
                    </div>
                    @if ($utilisateur->statut === 'desactive')
                        <span class="rounded bg-red-100 px-2 py-1 text-xs font-medium text-red-700">Compte désactivé</span>
                    @else
                        <span class="rounded bg-green-100 px-2 py-1 text-xs font-medium text-green-800">Compte actif</span>
                    @endif
                </div>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-gray-500">Créé le</dt><dd class="font-medium">{{ $utilisateur->created_at?->format('d/m/Y') }}</dd></div>
                    <div><dt class="text-gray-500">Dernière connexion</dt><dd class="font-medium">{{ $utilisateur->derniere_connexion_le ? \Illuminate\Support\Carbon::parse($utilisateur->derniere_connexion_le)->format('d/m/Y H:i') : 'Jamais' }}</dd></div>
                    <div><dt class="text-gray-500">Email vérifié</dt><dd class="font-medium">{{ $utilisateur->email_verified_at ? 'Oui' : 'Non' }}</dd></div>
                </dl>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Profil</h3>
                <form method="POST" action="{{ route('admin.utilisateurs.update', $utilisateur) }}" class="mt-3 grid gap-4 sm:grid-cols-2">
                    @csrf @method('PUT')
                    <div><label class="block text-sm font-medium">Prénom</label>
                        <input name="prenom" value="{{ old('prenom', $utilisateur->prenom) }}" @disabled(! $peutGerer) class="mt-1 w-full rounded border-gray-300"></div>
                    <div><label class="block text-sm font-medium">Nom</label>
                        <input name="nom" value="{{ old('nom', $utilisateur->nom) }}" @disabled(! $peutGerer) class="mt-1 w-full rounded border-gray-300"></div>
                    <div><label class="block text-sm font-medium">Email</label>
                        <input name="email" type="email" value="{{ old('email', $utilisateur->email) }}" @disabled(! $peutGerer) class="mt-1 w-full rounded border-gray-300"></div>
                    <div><label class="block text-sm font-medium">Téléphone</label>
                        <input name="telephone" value="{{ old('telephone', $utilisateur->telephone) }}" @disabled(! $peutGerer) class="mt-1 w-full rounded border-gray-300"></div>
                    <div><label class="block text-sm font-medium">Profil</label>
                        <select name="type_public" @disabled(! $peutGerer) class="mt-1 w-full rounded border-gray-300">
                            <option value="">Non précisé</option>
                            @foreach (['etudiant' => 'Étudiant(e)', 'professionnel' => 'Professionnel(le)', 'autre' => 'Autre'] as $valeur => $libelle)
                                <option value="{{ $valeur }}" @selected(old('type_public', $utilisateur->type_public) === $valeur)>{{ $libelle }}</option>
                            @endforeach
                        </select></div>
                    @if ($peutGerer)
                        <div class="flex items-end"><button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Enregistrer le profil</button></div>
                    @endif
                </form>
            </section>

            @if ($peutGerer)
                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Rôles</h3>
                    <form method="POST" action="{{ route('admin.utilisateurs.roles', $utilisateur) }}" class="mt-3 space-y-3">
                        @csrf @method('PUT')
                        <div class="flex flex-wrap gap-4 text-sm">
                            @foreach ($gerables as $code)
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="roles[]" value="{{ $code }}" @checked($utilisateur->roles->contains('code', $code)) class="rounded border-gray-300">
                                    {{ $libellesRoles[$code] }}
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-gray-500">Les rôles « Formateur » et « Super administrateur » ne se modifient pas ici : le formateur se gère depuis la page « Formateurs ».</p>
                        <button class="rounded bg-gray-800 px-4 py-2 text-sm text-white">Enregistrer les rôles</button>
                    </form>
                </section>

                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Accès au compte</h3>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <form method="POST" action="{{ route('admin.utilisateurs.statut', $utilisateur) }}">
                            @csrf @method('PATCH')
                            @if ($utilisateur->statut === 'desactive')
                                <input type="hidden" name="statut" value="actif">
                                <button class="rounded bg-green-700 px-4 py-2 text-sm text-white">Réactiver le compte</button>
                            @else
                                <input type="hidden" name="statut" value="desactive">
                                <button class="rounded bg-red-700 px-4 py-2 text-sm text-white" onclick="return confirm('Désactiver ce compte ? La personne sera déconnectée.')">Désactiver le compte</button>
                            @endif
                        </form>
                        <form method="POST" action="{{ route('admin.utilisateurs.reinitialiser', $utilisateur) }}">
                            @csrf
                            <button class="rounded border border-gray-300 px-4 py-2 text-sm">Envoyer un lien de réinitialisation du mot de passe</button>
                        </form>
                    </div>
                </section>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Candidatures</h3>
                <ul class="mt-3 divide-y divide-gray-100 text-sm">
                    @forelse ($candidatures as $candidature)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>{{ $candidature->formation->titre }} <span class="text-gray-400">· {{ $candidature->numero_dossier ?? 'brouillon' }}</span></span>
                            <span class="rounded bg-blue-50 px-2 py-0.5 text-xs text-blue-900">{{ $candidature->libelleStatut() }}</span>
                        </li>
                    @empty
                        <li class="py-2 text-gray-500">Aucune candidature.</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Inscriptions et attestations</h3>
                <ul class="mt-3 divide-y divide-gray-100 text-sm">
                    @forelse ($inscriptions as $inscription)
                        <li class="py-2">
                            {{ $inscription->session->formation->titre }}
                            <span class="text-gray-400">· du {{ $inscription->session->date_debut->format('d/m/Y') }} au {{ $inscription->session->date_fin->format('d/m/Y') }} · {{ ['confirmee' => 'Confirmée', 'annulee' => 'Annulée', 'terminee' => 'Terminée'][$inscription->statut] }}</span>
                            @if ($inscription->attestation) <span class="ml-1 rounded bg-green-50 px-2 py-0.5 text-xs text-green-800">Attestation {{ $inscription->attestation->numero }}</span> @endif
                        </li>
                    @empty
                        <li class="py-2 text-gray-500">Aucune inscription.</li>
                    @endforelse
                </ul>
            </section>

            @if ($journal->isNotEmpty())
                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Actions récentes effectuées par cette personne</h3>
                    <ul class="mt-3 divide-y divide-gray-100 text-xs text-gray-600">
                        @foreach ($journal as $ligne)
                            <li class="py-1.5">{{ $ligne->created_at?->format('d/m/Y H:i') }} · {{ $ligne->action }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($peutGerer && ! $utilisateur->roles->whereIn('code', ['admin', 'super_admin'])->count())
                <section class="rounded-lg border border-red-200 bg-red-50 p-6">
                    <h3 class="font-semibold text-red-800">Zone sensible : droit à l'effacement</h3>
                    <p class="mt-1 text-sm text-red-700">L'anonymisation efface les données personnelles de cette personne (nom, email, téléphone, pièces justificatives, textes libres) et désactive le compte. L'historique et les statistiques du Centre sont conservés. <strong>Cette opération est irréversible.</strong></p>
                    <form method="POST" action="{{ route('admin.utilisateurs.anonymiser', $utilisateur) }}" class="mt-3 flex flex-wrap items-center gap-3">
                        @csrf
                        <input name="confirmation" placeholder="Tapez ANONYMISER" autocomplete="off" class="rounded border-red-300">
                        <button class="rounded bg-red-700 px-4 py-2 text-sm text-white">Anonymiser ce compte</button>
                    </form>
                </section>
            @endif

            <a href="{{ route('admin.utilisateurs.index') }}" class="inline-block text-sm text-blue-900 hover:underline">← Retour à la liste</a>
        </div>
    </div>
</x-app-layout>
