@php
    $utilisateur = Auth::user();
    $estApprenant = \App\Models\Inscription::where('user_id', $utilisateur->id)->where('statut', 'confirmee')->exists();
    $estFormateur = \App\Models\Formateur::where('user_id', $utilisateur->id)->exists();
    $nonLues = $utilisateur->unreadNotifications()->count();

    // Espace personnel
    $liens = [['accueil', 'Tableau de bord', route('dashboard'), request()->routeIs('dashboard')]];
    $liens[] = ['dossier', 'Mes candidatures', route('candidatures.index'), request()->routeIs('candidatures.*')];
    if ($estApprenant) {
        $liens[] = ['diplome', 'Mes formations', route('mes-formations'), request()->routeIs('mes-formations*')];
        $liens[] = ['calendrier', 'Emploi du temps', route('emploi-du-temps'), request()->routeIs('emploi-du-temps')];
    }
    if ($estFormateur) {
        $liens[] = ['utilisateurs', 'Mes sessions', route('formateur.sessions.index'), request()->routeIs('formateur.sessions.*')];
        $liens[] = ['horloge', 'Planning formateur', route('formateur.emploi-du-temps'), request()->routeIs('formateur.emploi-du-temps')];
    }

    // Administration : uniquement les entrées autorisées pour ce compte
    $admin = [];
    if ($utilisateur->can('candidatures.voir')) {
        $admin[] = ['dossier', 'Candidatures', route('admin.candidatures.index'), request()->routeIs('admin.candidatures.*')];
    }
    if ($utilisateur->can('formations.gerer')) {
        $admin[] = ['catalogue', 'Formations', route('admin.formations.index'), request()->routeIs('admin.formations.*')];
    }
    if ($utilisateur->can('sessions.gerer')) {
        $admin[] = ['calendrier', 'Sessions', route('admin.sessions.index'), request()->routeIs('admin.sessions.*')];
        $admin[] = ['salle', 'Salles', route('admin.salles.index'), request()->routeIs('admin.salles.*')];
    }
    if ($utilisateur->can('utilisateurs.gerer')) {
        $admin[] = ['utilisateurs', 'Utilisateurs', route('admin.utilisateurs.index'), request()->routeIs('admin.utilisateurs.*')];
        $admin[] = ['diplome', 'Formateurs', route('admin.formateurs.index'), request()->routeIs('admin.formateurs.*')];
    }
    if ($utilisateur->can('entreprises.gerer')) {
        $admin[] = ['entreprise', 'Demandes entreprises', route('admin.entreprises.index'), request()->routeIs('admin.entreprises.*')];
    }
    if ($utilisateur->can('contenus.gerer')) {
        $admin[] = ['journal', 'Actualités', route('admin.actualites.index'), request()->routeIs('admin.actualites.*')];
        $admin[] = ['reglages', 'Informations du Centre', route('admin.contenus.edit'), request()->routeIs('admin.contenus.*')];
        $admin[] = ['etoile', 'Partenaires', route('admin.partenaires.index'), request()->routeIs('admin.partenaires.*')];
        $admin[] = ['document', 'Documents publics', route('admin.documents.index'), request()->routeIs('admin.documents.*')];
    }
    if ($utilisateur->can('candidatures.voir')) {
        $admin[] = ['courrier', 'Journal des emails', route('admin.emails.index'), request()->routeIs('admin.emails.*')];
    }
    if ($utilisateur->can('statistiques.voir')) {
        $admin[] = ['graphique', 'Statistiques', route('admin.statistiques'), request()->routeIs('admin.statistiques')];
    }
    $adminActif = collect($admin)->contains(fn ($l) => $l[3]);

    $initiales = collect(explode(' ', $utilisateur->name))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');
@endphp

<nav x-data="{ open: false }" @keydown.escape.window="open = false" class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur" aria-label="Navigation de l'espace personnel">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-4">
            <div class="flex min-w-0 items-center gap-6">
                <a href="{{ route('dashboard') }}" class="shrink-0 rounded-lg" aria-label="Tableau de bord">
                    <x-marque compact />
                </a>

                <div class="hidden items-center gap-1 lg:flex">
                    @foreach ($liens as [$icone, $libelle, $url, $actif])
                        <x-nav-link :href="$url" :active="$actif">{{ $libelle }}</x-nav-link>
                    @endforeach

                    @if ($admin)
                        <x-dropdown align="left" width="w-64">
                            <x-slot name="trigger">
                                <button type="button" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold transition {{ $adminActif ? 'bg-marque-50 text-marque-900' : 'text-slate-600 hover:bg-slate-100 hover:text-marque-900' }}">
                                    Administration <x-icone nom="chevron-bas" class="h-4 w-4" />
                                </button>
                            </x-slot>
                            <x-slot name="content">
                                @foreach ($admin as [$icone, $libelle, $url, $actif])
                                    <x-dropdown-link :href="$url" class="{{ $actif ? 'bg-marque-50 text-marque-900' : '' }}">
                                        <x-icone :nom="$icone" class="h-4 w-4 text-slate-400" /> {{ $libelle }}
                                    </x-dropdown-link>
                                @endforeach
                            </x-slot>
                        </x-dropdown>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-1 sm:gap-2">
                <a href="{{ route('formations.index') }}" class="btn-fantome hidden xl:inline-flex">
                    <x-icone nom="catalogue" class="h-4 w-4" /> Catalogue
                </a>

                <a href="{{ route('dashboard') }}#notifications" class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-marque-900"
                   aria-label="Notifications{{ $nonLues ? ' : '.$nonLues.' non lue(s)' : '' }}">
                    <x-icone nom="cloche" />
                    @if ($nonLues)
                        <span class="absolute right-1.5 top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-or-400 px-1 text-[10px] font-bold text-marque-950">{{ $nonLues > 9 ? '9+' : $nonLues }}</span>
                    @endif
                </a>

                <div class="hidden sm:block">
                    <x-dropdown align="right" width="w-64">
                        <x-slot name="trigger">
                            <button type="button" class="flex items-center gap-2 rounded-full py-1 pl-1 pr-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-marque-900 text-xs font-bold text-or-200">{{ $initiales }}</span>
                                <span class="hidden max-w-[10rem] truncate md:block">{{ $utilisateur->name }}</span>
                                <x-icone nom="chevron-bas" class="h-4 w-4 text-slate-400" />
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="border-b border-slate-100 px-3 pb-2.5 pt-1.5">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $utilisateur->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $utilisateur->email }}</p>
                            </div>
                            <div class="pt-1.5">
                                <x-dropdown-link :href="route('profile.edit')"><x-icone nom="utilisateur" class="h-4 w-4 text-slate-400" /> Mon profil</x-dropdown-link>
                                <x-dropdown-link :href="url('/')"><x-icone nom="accueil" class="h-4 w-4 text-slate-400" /> Retour au site</x-dropdown-link>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-start text-sm font-medium text-red-600 transition hover:bg-red-50">
                                        <x-icone nom="deconnexion" class="h-4 w-4" /> Se déconnecter
                                    </button>
                                </form>
                            </div>
                        </x-slot>
                    </x-dropdown>
                </div>

                <button type="button" @click="open = ! open" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 lg:hidden"
                        :aria-expanded="open.toString()" aria-controls="menu-espace" aria-label="Menu">
                    <x-icone nom="menu" x-show="!open" class="h-6 w-6" />
                    <x-icone nom="croix" x-show="open" x-cloak class="h-6 w-6" />
                </button>
            </div>
        </div>
    </div>

    {{-- Menu mobile --}}
    <div id="menu-espace" x-show="open" x-cloak x-transition.opacity.duration.150ms class="max-h-[calc(100vh-4rem)] overflow-y-auto border-t border-slate-200 bg-white lg:hidden">
        <div class="space-y-1 px-4 py-3">
            @foreach ($liens as [$icone, $libelle, $url, $actif])
                <x-responsive-nav-link :href="$url" :active="$actif"><x-icone :nom="$icone" class="text-slate-400" /> {{ $libelle }}</x-responsive-nav-link>
            @endforeach
            <x-responsive-nav-link :href="route('formations.index')"><x-icone nom="catalogue" class="text-slate-400" /> Catalogue des formations</x-responsive-nav-link>
        </div>

        @if ($admin)
            <div class="border-t border-slate-100 px-4 py-3">
                <p class="px-3 pb-1 text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Administration</p>
                <div class="space-y-1">
                    @foreach ($admin as [$icone, $libelle, $url, $actif])
                        <x-responsive-nav-link :href="$url" :active="$actif"><x-icone :nom="$icone" class="text-slate-400" /> {{ $libelle }}</x-responsive-nav-link>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="border-t border-slate-200 px-4 py-4">
            <div class="flex items-center gap-3 px-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-marque-900 text-sm font-bold text-or-200">{{ $initiales }}</span>
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-900">{{ $utilisateur->name }}</p>
                    <p class="truncate text-sm text-slate-500">{{ $utilisateur->email }}</p>
                </div>
            </div>
            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')"><x-icone nom="utilisateur" class="text-slate-400" /> Mon profil</x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-start text-base font-semibold text-red-600 hover:bg-red-50">
                        <x-icone nom="deconnexion" /> Se déconnecter
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
