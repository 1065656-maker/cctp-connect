<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('candidatures.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-marque-700 hover:text-marque-950"><x-icone nom="fleche-gauche" class="h-4 w-4" /> Mes candidatures</a>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Candidature : {{ $candidature->formation->titre }}</h2>
            <x-statut-candidature :candidature="$candidature" class="text-sm" />
        </div>
    </x-slot>

    @php
        $modifiable = $candidature->estModifiable();

        // Étapes du parcours : où en est le dossier ?
        $etapes = ['Dossier', 'Soumission', 'Examen', 'Décision', 'Inscription'];
        $rang = [
            'brouillon' => 0, 'complement' => 1, 'soumise' => 1, 'en_examen' => 2,
            'acceptee' => 3, 'refusee' => 3, 'liste_attente' => 3, 'inscription_confirmee' => 4,
        ][$candidature->statut] ?? 0;

        // Liste de contrôle avant soumission (mêmes règles que le serveur)
        $fournis = $candidature->documents->pluck('type')->all();
        $controles = [['Lettre de motivation rédigée', filled($candidature->motivation)]];
        if ($sessionsChoisissables->isNotEmpty()) {
            $controles[] = ['Session choisie', (bool) $candidature->session_souhaitee_id];
        }
        foreach ($pieces as $type => $piece) {
            if ($piece['obligatoire']) {
                $controles[] = [$piece['libelle'], in_array($type, $fournis, true)];
            }
        }
        $faits = collect($controles)->where(1, true)->count();
        $pret = $faits === count($controles);
        $tailleMo = round(config('candidature.taille_max_ko') / 1024);
    @endphp

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8"
         x-data="dossierCandidature()" @beforeunload.window="avertir($event)">

        {{-- Messages --}}
        <div class="space-y-3">
            @if (session('succes'))
                <p role="status" class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800"><x-icone nom="coche" /> {{ session('succes') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <p class="flex items-center gap-2 font-semibold"><x-icone nom="alerte" /> Votre dossier n'a pas pu être enregistré :</p>
                    <ul class="mt-2 list-disc space-y-1 pl-9">
                        @foreach ($errors->all() as $erreur) <li>{{ $erreur }}</li> @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- Parcours --}}
        <section class="carte mt-4 p-5 sm:p-6" aria-label="Avancement du dossier">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-gray-500">Numéro de dossier</p>
                    <p class="font-bold text-slate-900">{{ $candidature->numero_dossier ?? 'Attribué à la soumission' }}</p>
                </div>
                @if ($candidature->soumise_le)
                    <p class="text-sm text-slate-500">Soumise le {{ $candidature->soumise_le->format('d/m/Y à H:i') }}</p>
                @endif
            </div>
            <ol class="mt-6 grid grid-cols-5 gap-2">
                @foreach ($etapes as $i => $etape)
                    @php $etat = $i < $rang ? 'fait' : ($i === $rang ? 'courant' : 'avenir'); @endphp
                    <li class="flex flex-col gap-2" @if ($etat === 'courant') aria-current="step" @endif>
                        <span class="h-1.5 rounded-full {{ $etat === 'fait' ? 'bg-marque-800' : ($etat === 'courant' ? ($candidature->statut === 'refusee' ? 'bg-red-500' : 'bg-or-400') : 'bg-slate-200') }}"></span>
                        <span class="text-[0.7rem] font-semibold sm:text-xs {{ $etat === 'avenir' ? 'text-slate-400' : 'text-slate-800' }}">{{ $etape }}</span>
                    </li>
                @endforeach
            </ol>

            @if ($candidature->statut === 'complement')
                <div class="mt-5 flex gap-3 rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900">
                    <x-icone nom="alerte" class="text-orange-500" />
                    <div>
                        <p class="font-semibold">Un complément est demandé : mettez votre dossier à jour puis soumettez-le à nouveau.</p>
                        @if (filled($candidature->message_complement))
                            <p class="mt-2 whitespace-pre-line">{{ $candidature->message_complement }}</p>
                        @endif
                    </div>
                </div>
            @endif
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-8">
                @if ($candidature->inscription)
                    @php $laSession = $candidature->inscription->session; @endphp
                    <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
                        <h3 class="flex items-center gap-2 font-bold text-emerald-900"><x-icone nom="calendrier" /> Votre session</h3>
                        <p class="mt-2 text-sm text-emerald-900">Du {{ $laSession->date_debut->format('d/m/Y H:i') }} au {{ $laSession->date_fin->format('d/m/Y H:i') }}
                            @if ($laSession->salle) — Lieu : {{ $laSession->salle->nom }} @endif</p>
                    </section>
                @endif

                @if ($candidature->sessionSouhaitee && ! $modifiable && ! $candidature->inscription)
                    <section class="carte p-6">
                        <h3 class="font-bold text-gray-900">Session souhaitée</h3>
                        <p class="mt-2 text-sm text-gray-700">Du {{ $candidature->sessionSouhaitee->date_debut->format('d/m/Y') }} au {{ $candidature->sessionSouhaitee->date_fin->format('d/m/Y') }} ({{ $candidature->sessionSouhaitee->libelleModalite() }})</p>
                    </section>
                @endif

                {{-- Étape 1 : informations et motivation --}}
                <section class="carte p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="surtitre">Étape 1</p>
                            <h3 class="mt-1 text-lg font-bold text-gray-900">Lettre de motivation</h3>
                        </div>
                        <span x-show="modifie" x-cloak class="pastille bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-200">Modifications non enregistrées</span>
                    </div>

                    @if ($modifiable)
                        <form method="POST" action="{{ route('candidatures.update', $candidature) }}" class="mt-5 space-y-5"
                              id="formulaire-brouillon" @input="modifie = true" @change="modifie = true" @submit="envoiEnCours = true">
                            @csrf @method('PUT')
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="type_public" class="champ-label">Vous êtes</label>
                                    <select id="type_public" name="type_public" class="w-full">
                                        <option value="">Non précisé</option>
                                        @foreach (['etudiant' => 'Étudiant(e)', 'professionnel' => 'Professionnel(le)', 'autre' => 'Autre'] as $valeur => $libelle)
                                            <option value="{{ $valeur }}" @selected(old('type_public', auth()->user()->type_public) === $valeur)>{{ $libelle }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @if ($sessionsChoisissables->isNotEmpty() || $candidature->session_souhaitee_id)
                                    <div>
                                        <label for="session_souhaitee_id" class="champ-label">Session souhaitée</label>
                                        <select id="session_souhaitee_id" name="session_souhaitee_id" class="w-full" @error('session_souhaitee_id') aria-invalid="true" @enderror>
                                            <option value="">{{ $sessionsChoisissables->isNotEmpty() ? 'Choisir une session…' : 'Aucune session disponible pour le moment' }}</option>
                                            @foreach ($sessionsChoisissables as $choix)
                                                <option value="{{ $choix->id }}" @selected((int) old('session_souhaitee_id', $candidature->session_souhaitee_id) === $choix->id)>
                                                    Du {{ $choix->date_debut->format('d/m/Y') }} au {{ $choix->date_fin->format('d/m/Y') }} · {{ $choix->libelleModalite() }} · {{ $choix->placesRestantes() }} place(s)
                                                </option>
                                            @endforeach
                                        </select>
                                        <x-input-error :messages="$errors->get('session_souhaitee_id')" class="mt-2" />
                                    </div>
                                @endif
                            </div>
                            @if ($sessionsChoisissables->isNotEmpty())
                                <p class="champ-aide -mt-3">Seules les sessions ouvertes aux inscriptions et disposant de places sont proposées.</p>
                            @endif

                            <div>
                                <label for="motivation" class="champ-label">Pourquoi souhaitez-vous suivre cette formation ?</label>
                                <textarea id="motivation" name="motivation" rows="9" maxlength="5000" class="w-full leading-relaxed"
                                          placeholder="Présentez votre parcours, votre projet et ce que vous attendez de la formation."
                                          @error('motivation') aria-invalid="true" @enderror>{{ old('motivation', $candidature->motivation) }}</textarea>
                                <div class="mt-1.5 flex items-start justify-between gap-3">
                                    <x-input-error :messages="$errors->get('motivation')" />
                                    <p class="ml-auto shrink-0 text-xs text-slate-400" data-compteur-pour="motivation" aria-live="polite"></p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                <button class="btn-primaire">Enregistrer le brouillon</button>
                                <span class="text-xs text-slate-500">Vous pouvez revenir compléter votre dossier à tout moment.</span>
                            </div>
                        </form>
                    @else
                        <p class="mt-4 whitespace-pre-line leading-relaxed text-gray-700">{{ $candidature->motivation }}</p>
                    @endif
                </section>

                {{-- Étape 2 : pièces justificatives --}}
                <section class="carte p-6">
                    <p class="surtitre">Étape 2</p>
                    <h3 class="mt-1 text-lg font-bold text-gray-900">Pièces justificatives</h3>
                    <p class="mt-1 text-sm text-gray-500">Formats : PDF, JPG ou PNG, {{ $tailleMo }} Mo maximum par fichier. Liste provisoire, à confirmer par le CCTP.</p>
                    <x-input-error :messages="$errors->get('documents')" class="mt-3" />
                    <x-input-error :messages="$errors->get('fichier')" class="mt-3" />

                    <ul class="mt-5 space-y-3">
                        @foreach ($pieces as $type => $piece)
                            @php $document = $candidature->documents->firstWhere('type', $type); @endphp
                            <li class="rounded-xl border {{ $document ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200' }} p-4">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $document ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400' }}">
                                            <x-icone :nom="$document ? 'coche' : 'document'" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900">{{ $piece['libelle'] }}
                                                <span class="ml-1 text-xs font-medium {{ $piece['obligatoire'] ? 'text-red-600' : 'text-gray-400' }}">{{ $piece['obligatoire'] ? '(obligatoire)' : '(facultatif)' }}</span>
                                            </p>
                                            @if ($document)
                                                <a href="{{ route('candidatures.documents.show', [$candidature, $document]) }}" class="block truncate text-sm font-medium text-marque-700 hover:underline">{{ $document->nom_original }}</a>
                                            @else
                                                <p class="text-sm text-gray-400">Non fourni</p>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($modifiable)
                                        <div class="flex items-center gap-2">
                                            <form method="POST" action="{{ route('candidatures.documents.store', $candidature) }}" enctype="multipart/form-data"
                                                  x-data="{ nom: '', erreur: '' }" @submit="avantEnvoi($event)">
                                                @csrf
                                                <input type="hidden" name="type" value="{{ $type }}">
                                                <label class="btn-secondaire btn-sm cursor-pointer" :class="nom && 'opacity-70'">
                                                    <x-icone nom="televerser" class="h-4 w-4" />
                                                    <span x-text="nom ? 'Envoi…' : '{{ $document ? 'Remplacer' : 'Envoyer' }}'">{{ $document ? 'Remplacer' : 'Envoyer' }}</span>
                                                    <input type="file" name="fichier" accept=".pdf,.jpg,.jpeg,.png" required class="sr-only"
                                                           data-max-octets="{{ config('candidature.taille_max_ko') * 1024 }}"
                                                           @change="
                                                               const f = $event.target.files[0]; erreur = '';
                                                               if (!f) return;
                                                               if (f.size > Number($event.target.dataset.maxOctets)) {
                                                                   erreur = 'Ce fichier fait ' + (f.size / 1048576).toFixed(1).replace('.', ',') + ' Mo : la limite est de {{ $tailleMo }} Mo.';
                                                                   $event.target.value = ''; return;
                                                               }
                                                               nom = f.name; $el.form.requestSubmit();
                                                           ">
                                                </label>
                                                <noscript><button class="btn-secondaire btn-sm">Valider</button></noscript>
                                                <p x-show="erreur" x-text="erreur" x-cloak role="alert" class="mt-2 max-w-[16rem] text-xs font-medium text-red-600"></p>
                                            </form>
                                            @if ($document)
                                                <form method="POST" action="{{ route('candidatures.documents.destroy', [$candidature, $document]) }}" data-confirmer="Supprimer « {{ $document->nom_original }} » ?">
                                                    @csrf @method('DELETE')
                                                    <button class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Supprimer {{ $piece['libelle'] }}" title="Supprimer">
                                                        <x-icone nom="poubelle" class="h-4 w-4" />
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            {{-- Récapitulatif et soumission --}}
            <aside class="lg:col-span-4">
                <div class="space-y-6 lg:sticky lg:top-24">
                    @if ($modifiable)
                        <section class="carte p-6">
                            <p class="surtitre">Étape 3</p>
                            <h3 class="mt-1 text-lg font-bold text-gray-900">Soumettre le dossier</h3>

                            <div class="mt-4">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="font-semibold text-slate-700">Dossier complet à</span>
                                    <span class="font-bold text-marque-900">{{ count($controles) ? round(100 * $faits / count($controles)) : 100 }} %</span>
                                </div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full {{ $pret ? 'bg-emerald-500' : 'bg-or-400' }} transition-all" style="width: {{ count($controles) ? round(100 * $faits / count($controles)) : 100 }}%"></div>
                                </div>
                            </div>

                            <ul class="mt-5 space-y-2.5 text-sm">
                                @foreach ($controles as [$libelle, $ok])
                                    <li class="flex items-center gap-2.5 {{ $ok ? 'text-slate-700' : 'text-slate-500' }}">
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $ok ? 'bg-emerald-500 text-white' : 'border-2 border-slate-300' }}">
                                            @if ($ok) <x-icone nom="coche" class="h-3.5 w-3.5" /> @endif
                                        </span>
                                        {{ $libelle }}
                                    </li>
                                @endforeach
                            </ul>

                            <form method="POST" action="{{ route('candidatures.soumettre', $candidature) }}" class="mt-6"
                                  data-confirmer="Soumettre votre candidature ? Vous ne pourrez plus la modifier, sauf si un complément vous est demandé."
                                  @submit="avantEnvoi($event)">
                                @csrf
                                <button class="btn-primaire btn-lg w-full">Soumettre ma candidature</button>
                            </form>
                            <p class="mt-3 text-xs leading-relaxed text-gray-500">Après soumission, vous ne pourrez plus modifier votre dossier, sauf si un complément vous est demandé.</p>
                        </section>
                    @else
                        <section class="carte p-6">
                            <h3 class="font-bold text-gray-900">Et maintenant ?</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                @switch($candidature->statut)
                                    @case('soumise') Votre dossier a bien été reçu. Il sera examiné par l'équipe du Centre. @break
                                    @case('en_examen') Votre dossier est en cours d'examen. Vous serez notifié par email de la décision. @break
                                    @case('acceptee') Félicitations, votre candidature est acceptée ! Le Centre vous contactera pour finaliser votre inscription. @break
                                    @case('liste_attente') Vous êtes sur liste d'attente : vous serez prévenu si une place se libère. @break
                                    @case('inscription_confirmee') Votre inscription est confirmée. Retrouvez votre formation dans « Mes formations ». @break
                                    @default Vous serez notifié par email à chaque évolution de votre dossier.
                                @endswitch
                            </p>
                            @if ($candidature->statut === 'inscription_confirmee')
                                <a href="{{ route('mes-formations') }}" class="btn-primaire mt-4 w-full">Mes formations</a>
                            @endif
                        </section>
                    @endif

                    <a href="{{ route('formations.show', $candidature->formation->slug) }}" class="carte flex items-center gap-3 p-4 text-sm transition hover:border-marque-200">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-marque-50 text-marque-800"><x-icone nom="catalogue" /></span>
                        <span class="min-w-0 flex-1"><span class="block text-xs text-slate-500">Formation</span><span class="block truncate font-semibold text-slate-900">{{ $candidature->formation->titre }}</span></span>
                        <x-icone nom="fleche-droite" class="h-4 w-4 text-slate-400" />
                    </a>
                </div>
            </aside>
        </div>
    </div>

    <script>
        /*
         * Le texte de motivation et les pièces sont envoyés par des formulaires séparés.
         * Pour ne jamais perdre un texte saisi, le brouillon est enregistré automatiquement
         * avant l'envoi d'une pièce ou la soumission du dossier.
         */
        function dossierCandidature() {
            return {
                modifie: false,
                envoiEnCours: false,
                async enregistrerBrouillon() {
                    const formulaire = document.getElementById('formulaire-brouillon');
                    if (!formulaire || !this.modifie) return;
                    await fetch(formulaire.action, {
                        method: 'POST',
                        body: new FormData(formulaire),
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                        credentials: 'same-origin',
                    });
                    this.modifie = false;
                },
                avantEnvoi(evenement) {
                    const formulaire = evenement.target;
                    if (evenement.defaultPrevented) return;
                    if (formulaire.dataset.confirmer && !window.confirm(formulaire.dataset.confirmer)) {
                        evenement.preventDefault();
                        return;
                    }
                    formulaire.dataset.dejaConfirme = '1';
                    this.envoiEnCours = true;
                    if (!this.modifie) return;
                    evenement.preventDefault();
                    this.enregistrerBrouillon().finally(() => formulaire.submit());
                },
                avertir(evenement) {
                    if (this.modifie && !this.envoiEnCours) {
                        evenement.preventDefault();
                        evenement.returnValue = '';
                    }
                },
            };
        }
    </script>
</x-app-layout>
