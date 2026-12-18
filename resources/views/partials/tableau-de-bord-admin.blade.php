{{-- Administration --}}
@canany(['formations.gerer', 'candidatures.voir', 'sessions.gerer', 'utilisateurs.gerer', 'contenus.gerer', 'statistiques.voir', 'entreprises.gerer'])
    @php
        $tuiles = [];
        if ($utilisateur->can('candidatures.voir')) {
            $aTraiter = \App\Models\Candidature::whereIn('statut', ['soumise', 'en_examen'])->count();
            $tuiles[] = ['dossier', 'Gérer les candidatures', route('admin.candidatures.index'), $aTraiter ? $aTraiter.' à traiter' : null, 'bg-amber-100 text-amber-800'];
            $echoues = \App\Models\EmailLog::where('statut_envoi', 'echoue')->count();
            $tuiles[] = ['courrier', 'Journal des emails', route('admin.emails.index'), $echoues ? $echoues.' en échec' : null, 'bg-red-100 text-red-700'];
        }
        if ($utilisateur->can('formations.gerer')) $tuiles[] = ['catalogue', 'Gérer les formations', route('admin.formations.index'), null, ''];
        if ($utilisateur->can('sessions.gerer')) {
            $tuiles[] = ['calendrier', 'Gérer les sessions', route('admin.sessions.index'), null, ''];
            $tuiles[] = ['salle', 'Gérer les salles', route('admin.salles.index'), null, ''];
        }
        if ($utilisateur->can('utilisateurs.gerer')) {
            $tuiles[] = ['diplome', 'Gérer les formateurs', route('admin.formateurs.index'), null, ''];
            $tuiles[] = ['utilisateurs', 'Gérer les utilisateurs', route('admin.utilisateurs.index'), null, ''];
        }
        if ($utilisateur->can('entreprises.gerer')) {
            $nouvelles = \App\Models\DemandeEntreprise::where('statut', 'nouvelle')->count();
            $tuiles[] = ['entreprise', 'Demandes des entreprises', route('admin.entreprises.index'), $nouvelles ? $nouvelles.' nouvelle(s)' : null, 'bg-marque-100 text-marque-900'];
        }
        if ($utilisateur->can('contenus.gerer')) {
            $tuiles[] = ['journal', 'Gérer les actualités', route('admin.actualites.index'), null, ''];
            $tuiles[] = ['reglages', 'Informations du Centre (coordonnées, À propos)', route('admin.contenus.edit'), null, ''];
            $tuiles[] = ['etoile', 'Partenaires', route('admin.partenaires.index'), null, ''];
            $tuiles[] = ['document', 'Documents à télécharger', route('admin.documents.index'), null, ''];
        }
        if ($utilisateur->can('statistiques.voir')) $tuiles[] = ['graphique', 'Statistiques', route('admin.statistiques'), null, ''];
    @endphp
    <section>
        <h3 class="text-lg font-bold">Administration</h3>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($tuiles as [$icone, $titre, $url, $compteur, $couleur])
                <a href="{{ $url }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-marque-200 hover:shadow-carte">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 transition group-hover:bg-marque-900 group-hover:text-or-200"><x-icone :nom="$icone" /></span>
                    <span class="min-w-0 flex-1 text-sm font-semibold leading-snug text-slate-800">{{ $titre }}</span>
                    @if ($compteur) <span class="pastille shrink-0 {{ $couleur }}">{{ $compteur }}</span> @endif
                </a>
            @endforeach
        </div>
    </section>
@endcanany
