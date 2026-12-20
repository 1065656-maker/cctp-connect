<x-app-layout>
    @php
        $utilisateur = auth()->user();
        $prenom = $utilisateur->prenom ?: \Illuminate\Support\Str::before($utilisateur->name, ' ');
        $candidatures = \App\Models\Candidature::where('user_id', $utilisateur->id)->with('formation')->latest('updated_at')->get();
        $aFinaliser = $candidatures->filter(fn ($c) => $c->estModifiable());
        $enCours = $candidatures->whereIn('statut', ['soumise', 'en_examen', 'liste_attente'])->count();
        $estApprenant = \App\Models\Inscription::where('user_id', $utilisateur->id)->where('statut', 'confirmee')->exists();
        $estFormateur = \App\Models\Formateur::where('user_id', $utilisateur->id)->exists();
        $notifications = $utilisateur->notifications()->latest()->take(5)->get();
        $heure = (int) now()->format('H');
        // Personnel du Centre : l'administration passe en premier, sans message d'accueil « candidat »
        $estPersonnel = collect(['formations.gerer', 'candidatures.voir', 'sessions.gerer', 'utilisateurs.gerer', 'contenus.gerer', 'statistiques.voir', 'entreprises.gerer'])
            ->contains(fn ($p) => $utilisateur->can($p));
    @endphp

    <x-slot name="header">
        <p class="text-sm font-semibold text-or-600">{{ ucfirst(now()->locale('fr')->isoFormat('dddd D MMMM YYYY')) }}</p>
        <h2 class="mt-1 text-xl font-semibold leading-tight text-gray-800">{{ $heure >= 18 ? 'Bonsoir' : 'Bonjour' }} {{ $prenom }}</h2>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">

        {{-- Prochaine action : ce que l'utilisateur doit faire maintenant --}}
        @if ($aFinaliser->isNotEmpty())
            @php $premiere = $aFinaliser->first(); @endphp
            <section class="fond-motif relative overflow-hidden rounded-3xl p-6 text-white sm:p-8">
                <div class="grille-points pointer-events-none absolute inset-0"></div>
                <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="surtitre text-or-300">{{ $premiere->statut === 'complement' ? 'Complément demandé' : 'Dossier à finaliser' }}</p>
                        <p class="mt-2 text-xl font-bold text-white">{{ $premiere->formation->titre }}</p>
                        <p class="mt-1 text-sm text-slate-300">
                            {{ $premiere->statut === 'complement' ? 'Le Centre attend un complément pour poursuivre l\'examen de votre dossier.' : 'Votre candidature est enregistrée en brouillon : terminez-la et soumettez-la.' }}
                            @if ($aFinaliser->count() > 1) ({{ $aFinaliser->count() - 1 }} autre(s) dossier(s) à finaliser) @endif
                        </p>
                    </div>
                    <a href="{{ route('candidatures.show', $premiere) }}" class="btn-accent btn-lg shrink-0">Reprendre mon dossier <x-icone nom="fleche-droite" class="h-4 w-4" /></a>
                </div>
            </section>
        @elseif ($candidatures->isEmpty() && ! $estFormateur && ! $estPersonnel)
            <section class="carte flex flex-col gap-5 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                <div class="flex gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-or-100 text-or-700"><x-icone nom="catalogue" class="h-6 w-6" /></span>
                    <div>
                        <p class="text-lg font-bold text-slate-900">Bienvenue sur CCTP CONNECT</p>
                        <p class="mt-1 text-sm text-slate-500">Choisissez une formation dans le catalogue, puis déposez votre candidature en ligne.</p>
                    </div>
                </div>
                <a href="{{ route('formations.index') }}" class="btn-primaire btn-lg shrink-0">Parcourir le catalogue</a>
            </section>
        @endif

        {{-- Personnel du Centre : l'administration en premier --}}
        @include('partials.tableau-de-bord-admin')

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Mes candidatures --}}
            <section class="carte p-5 sm:p-6 lg:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <h3 class="text-lg font-bold">Mes candidatures</h3>
                    <a href="{{ route('candidatures.index') }}" class="lien-fleche">Tout voir <x-icone nom="fleche-droite" class="h-4 w-4" /></a>
                </div>
                @if ($candidatures->isEmpty())
                    <p class="vide mt-5">Vous n'avez pas encore de candidature.</p>
                @else
                    <div class="mt-5 grid grid-cols-3 gap-2 text-center sm:gap-3">
                        <div class="rounded-xl bg-slate-50 p-3"><p class="text-2xl font-extrabold text-marque-900">{{ $candidatures->count() }}</p><p class="text-xs text-slate-500">au total</p></div>
                        <div class="rounded-xl bg-slate-50 p-3"><p class="text-2xl font-extrabold text-amber-600">{{ $enCours }}</p><p class="text-xs text-slate-500">en examen</p></div>
                        <div class="rounded-xl bg-slate-50 p-3"><p class="text-2xl font-extrabold text-emerald-600">{{ $candidatures->whereIn('statut', ['acceptee', 'inscription_confirmee'])->count() }}</p><p class="text-xs text-slate-500">acceptée(s)</p></div>
                    </div>
                    <ul class="mt-5 divide-y divide-slate-100">
                        @foreach ($candidatures->take(4) as $candidature)
                            <li>
                                <a href="{{ route('candidatures.show', $candidature) }}" class="group flex items-center justify-between gap-3 py-3">
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold text-slate-900 group-hover:text-marque-800">{{ $candidature->formation->titre }}</span>
                                        <span class="block text-xs text-slate-500">{{ $candidature->numero_dossier ?? 'Brouillon' }} · mis à jour {{ $candidature->updated_at->locale('fr')->diffForHumans() }}</span>
                                    </span>
                                    <x-statut-candidature :candidature="$candidature" class="shrink-0" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Notifications --}}
            <section id="notifications" class="carte scroll-mt-24 p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-lg font-bold">Notifications</h3>
                    @if ($utilisateur->unreadNotifications->isNotEmpty())
                        <form method="POST" action="{{ route('notifications.lues') }}">
                            @csrf
                            <button class="text-xs font-semibold text-marque-700 hover:underline">Tout marquer comme lu</button>
                        </form>
                    @endif
                </div>
                @if ($notifications->isEmpty())
                    <div class="mt-5 rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-500">
                        <x-icone nom="cloche" class="mx-auto h-6 w-6 text-slate-300" />
                        <p class="mt-2">Aucune notification pour le moment.</p>
                    </div>
                @else
                    <ul class="mt-4 space-y-1">
                        @foreach ($notifications as $notification)
                            <li>
                                <a href="{{ route('candidatures.show', $notification->data['candidature_id']) }}" class="flex gap-3 rounded-xl p-2.5 text-sm transition hover:bg-slate-50">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $notification->read_at ? 'bg-slate-200' : 'bg-or-400' }}" aria-hidden="true"></span>
                                    <span>
                                        <span class="block {{ $notification->read_at ? 'text-gray-500' : 'font-semibold text-gray-900' }}">{{ $notification->data['message'] }}</span>
                                        <span class="text-xs text-gray-400">{{ $notification->created_at->format('d/m/Y H:i') }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Raccourcis --}}
        <section>
            <h3 class="text-lg font-bold">Accès rapides</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @php
                    $raccourcis = [];
                    if ($estApprenant) {
                        $raccourcis[] = ['diplome', 'Mes formations', 'Supports, annonces et attestations', route('mes-formations')];
                        $raccourcis[] = ['calendrier', 'Mon emploi du temps', 'Vos séances à venir', route('emploi-du-temps')];
                    }
                    if ($estFormateur) {
                        $raccourcis[] = ['utilisateurs', 'Espace formateur : mes sessions', 'Supports et annonces', route('formateur.sessions.index')];
                        $raccourcis[] = ['horloge', 'Espace formateur : mon emploi du temps', 'Vos séances à animer', route('formateur.emploi-du-temps')];
                    }
                    $raccourcis[] = ['catalogue', 'Consulter le catalogue des formations', 'Trouver une nouvelle formation', route('formations.index')];
                    $raccourcis[] = ['utilisateur', 'Mon profil', 'Coordonnées et mot de passe', route('profile.edit')];
                @endphp
                @foreach ($raccourcis as [$icone, $titre, $texte, $url])
                    <a href="{{ $url }}" class="carte-interactive group flex items-start gap-4 p-5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-marque-50 text-marque-800 transition group-hover:bg-marque-900 group-hover:text-or-200"><x-icone :nom="$icone" /></span>
                        <span><span class="block font-semibold text-slate-900">{{ $titre }}</span><span class="mt-0.5 block text-xs text-slate-500">{{ $texte }}</span></span>
                    </a>
                @endforeach
            </div>
        </section>

    </div>
</x-app-layout>
