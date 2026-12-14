<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Utilisateurs</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <form method="GET" class="flex flex-wrap gap-2">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Nom ou email" class="rounded border-gray-300">
                    <select name="role" class="rounded border-gray-300">
                        <option value="">Tous les rôles</option>
                        @foreach ($libellesRoles as $code => $libelle)
                            <option value="{{ $code }}" @selected(request('role') === $code)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                    <select name="statut" class="rounded border-gray-300">
                        <option value="">Tous les statuts</option>
                        <option value="actif" @selected(request('statut') === 'actif')>Actifs</option>
                        <option value="desactive" @selected(request('statut') === 'desactive')>Désactivés</option>
                    </select>
                    <button class="rounded bg-gray-800 px-4 py-2 text-sm text-white">Filtrer</button>
                </form>
                <a href="{{ route('admin.utilisateurs.create') }}" class="rounded bg-blue-900 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">+ Nouveau compte</a>
            </div>

            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr><th class="px-4 py-3">Nom</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Rôles</th><th class="px-4 py-3">Statut</th><th class="px-4 py-3">Dernière connexion</th><th></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($utilisateurs as $utilisateur)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $utilisateur->name }}</td>
                                <td class="px-4 py-3">{{ $utilisateur->email }}</td>
                                <td class="px-4 py-3">
                                    @foreach ($utilisateur->roles as $role)
                                        <span class="mr-1 rounded bg-blue-50 px-2 py-0.5 text-xs text-blue-900">{{ $role->libelle }}</span>
                                    @endforeach
                                </td>
                                <td class="px-4 py-3">
                                    @if ($utilisateur->statut === 'desactive')
                                        <span class="rounded bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">Désactivé</span>
                                    @else
                                        <span class="rounded bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Actif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $utilisateur->derniere_connexion_le ? \Illuminate\Support\Carbon::parse($utilisateur->derniere_connexion_le)->format('d/m/Y H:i') : 'Jamais' }}</td>
                                <td class="px-4 py-3"><a href="{{ route('admin.utilisateurs.show', $utilisateur) }}" class="text-blue-900 hover:underline">Ouvrir</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Aucun utilisateur ne correspond à ces critères.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $utilisateurs->links() }}
        </div>
    </div>
</x-app-layout>
