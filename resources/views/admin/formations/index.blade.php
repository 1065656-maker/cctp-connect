<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Gestion des formations</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('succes'))
                <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p>
            @endif
            @error('statut')
                <p class="rounded bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap items-center justify-between gap-3">
                <form method="GET" class="flex flex-wrap gap-2">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher un titre" class="rounded border-gray-300">
                    <select name="statut" class="rounded border-gray-300">
                        <option value="">Tous les statuts</option>
                        @foreach (['brouillon' => 'Brouillon', 'publiee' => 'Publiée', 'archivee' => 'Archivée'] as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(request('statut') === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                    <button class="rounded bg-gray-800 px-4 py-2 text-sm text-white">Filtrer</button>
                </form>
                <a href="{{ route('admin.formations.create') }}" class="rounded bg-blue-900 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">+ Nouvelle formation</a>
            </div>

            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Titre</th><th class="px-4 py-3">Catégorie</th>
                            <th class="px-4 py-3">Durée</th><th class="px-4 py-3">Statut</th><th class="px-4 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($formations as $formation)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $formation->titre }}</td>
                                <td class="px-4 py-3">{{ $formation->categorie->nom }}</td>
                                <td class="px-4 py-3">@if ($formation->duree_heures) {{ $formation->duree_heures }} h @else <span class="rounded bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">Durée manquante</span> @endif</td>
                                <td class="px-4 py-3">
                                    @php $badges = ['brouillon' => ['Brouillon', 'bg-yellow-100 text-yellow-800'], 'publiee' => ['Publiée', 'bg-green-100 text-green-800'], 'archivee' => ['Archivée', 'bg-gray-200 text-gray-700']]; @endphp
                                    <span class="rounded px-2 py-1 text-xs font-medium {{ $badges[$formation->statut][1] }}">{{ $badges[$formation->statut][0] }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <a href="{{ route('admin.formations.edit', $formation) }}" class="text-blue-900 hover:underline">Modifier</a>
                                        @foreach ([
                                            'publiee' => ['Publier', 'brouillon'],
                                            'brouillon' => ['Dépublier', 'publiee'],
                                            'archivee' => ['Archiver', null],
                                        ] as $cible => [$libelle, $seulementDepuis])
                                            @if ($formation->statut !== $cible && ($seulementDepuis === null ? $formation->statut !== 'archivee' : $formation->statut === $seulementDepuis || ($cible === 'publiee' && $formation->statut === 'archivee')))
                                                <form method="POST" action="{{ route('admin.formations.statut', $formation) }}"
                                                      @if ($cible === 'archivee') data-confirmer="Archiver « {{ $formation->titre }} » ? Elle ne sera plus visible dans le catalogue." @endif>
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="statut" value="{{ $cible }}">
                                                    <button class="font-semibold {{ $cible === 'archivee' ? 'text-red-600' : ($cible === 'publiee' ? 'text-emerald-700' : 'text-gray-700') }} hover:underline">{{ $libelle }}</button>
                                                </form>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Aucune formation pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $formations->links() }}
        </div>
    </div>
</x-app-layout>
