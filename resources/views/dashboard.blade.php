<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Mon espace</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <p class="text-gray-700">Bonjour {{ auth()->user()->name }}, vous êtes connecté.</p>
            </div>

            @php $notifications = auth()->user()->notifications()->latest()->take(5)->get(); @endphp
            @if ($notifications->isNotEmpty())
                <div class="rounded-lg bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-gray-900">Notifications</h3>
                        @if (auth()->user()->unreadNotifications->isNotEmpty())
                            <form method="POST" action="{{ route('notifications.lues') }}">
                                @csrf
                                <button class="text-sm text-blue-900 hover:underline">Tout marquer comme lu</button>
                            </form>
                        @endif
                    </div>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($notifications as $notification)
                            <li class="{{ $notification->read_at ? 'text-gray-500' : 'font-medium text-gray-900' }}">
                                <a href="{{ route('candidatures.show', $notification->data['candidature_id']) }}" class="hover:underline">{{ $notification->data['message'] }}</a>
                                <span class="text-xs text-gray-400">— {{ $notification->created_at->format('d/m/Y H:i') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="rounded-lg bg-white p-6 shadow-sm">
                <a href="{{ route('candidatures.index') }}" class="block text-blue-900 hover:underline">Mes candidatures →</a>
                @if (\App\Models\Inscription::where('user_id', auth()->id())->where('statut', 'confirmee')->exists())
                    <a href="{{ route('mes-formations') }}" class="mt-2 block text-blue-900 hover:underline">Mes formations →</a>
                    <a href="{{ route('emploi-du-temps') }}" class="mt-2 block text-blue-900 hover:underline">Mon emploi du temps →</a>
                @endif
                @if (\App\Models\Formateur::where('user_id', auth()->id())->exists())
                    <a href="{{ route('formateur.sessions.index') }}" class="mt-2 block text-blue-900 hover:underline">Espace formateur : mes sessions →</a>
                    <a href="{{ route('formateur.emploi-du-temps') }}" class="mt-2 block text-blue-900 hover:underline">Espace formateur : mon emploi du temps →</a>
                @endif
                <a href="{{ route('formations.index') }}" class="mt-2 block text-blue-900 hover:underline">Consulter le catalogue des formations →</a>
            </div>

            @canany(['formations.gerer', 'candidatures.voir', 'sessions.gerer', 'utilisateurs.gerer', 'contenus.gerer', 'statistiques.voir', 'entreprises.gerer'])
                <div class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Administration</h3>
                    @can('formations.gerer')
                        <a href="{{ route('admin.formations.index') }}" class="mt-2 block text-blue-900 hover:underline">Gérer les formations →</a>
                    @endcan
                    @can('candidatures.voir')
                        <a href="{{ route('admin.candidatures.index') }}" class="mt-2 block text-blue-900 hover:underline">Gérer les candidatures →</a>
                        <a href="{{ route('admin.emails.index') }}" class="mt-2 block text-blue-900 hover:underline">Journal des emails
                            @php $echoues = \App\Models\EmailLog::where('statut_envoi', 'echoue')->count(); @endphp
                            @if ($echoues > 0) <span class="ml-1 rounded bg-red-100 px-2 py-0.5 text-xs text-red-700">{{ $echoues }} en échec</span> @endif →</a>
                    @endcan
                    @can('sessions.gerer')
                        <a href="{{ route('admin.sessions.index') }}" class="mt-2 block text-blue-900 hover:underline">Gérer les sessions →</a>
                        <a href="{{ route('admin.salles.index') }}" class="mt-2 block text-blue-900 hover:underline">Gérer les salles →</a>
                    @endcan
                    @can('utilisateurs.gerer')
                        <a href="{{ route('admin.formateurs.index') }}" class="mt-2 block text-blue-900 hover:underline">Gérer les formateurs →</a>
                        <a href="{{ route('admin.utilisateurs.index') }}" class="mt-2 block text-blue-900 hover:underline">Gérer les utilisateurs →</a>
                    @endcan
                    @can('contenus.gerer')
                        <a href="{{ route('admin.actualites.index') }}" class="mt-2 block text-blue-900 hover:underline">Gérer les actualités →</a>
                        <a href="{{ route('admin.contenus.edit') }}" class="mt-2 block text-blue-900 hover:underline">Informations du Centre (coordonnées, À propos) →</a>
                        <a href="{{ route('admin.partenaires.index') }}" class="mt-2 block text-blue-900 hover:underline">Partenaires →</a>
                        <a href="{{ route('admin.documents.index') }}" class="mt-2 block text-blue-900 hover:underline">Documents à télécharger →</a>
                    @endcan
                    @can('statistiques.voir')
                        <a href="{{ route('admin.statistiques') }}" class="mt-2 block text-blue-900 hover:underline">Statistiques →</a>
                    @endcan
                    @can('entreprises.gerer')
                        <a href="{{ route('admin.entreprises.index') }}" class="mt-2 block text-blue-900 hover:underline">Demandes des entreprises
                            @php $nouvelles = \App\Models\DemandeEntreprise::where('statut', 'nouvelle')->count(); @endphp
                            @if ($nouvelles > 0) <span class="ml-1 rounded bg-blue-100 px-2 py-0.5 text-xs text-blue-900">{{ $nouvelles }} nouvelle(s)</span> @endif →</a>
                    @endcan
                </div>
            @endcanany
        </div>
    </div>
</x-app-layout>
