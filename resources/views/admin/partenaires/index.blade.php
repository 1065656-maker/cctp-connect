<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Partenaires institutionnels</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif
            @if ($errors->any())
                <div class="rounded bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $erreur) <p>{{ $erreur }}</p> @endforeach</div>
            @endif

            <form method="POST" action="{{ route('admin.partenaires.store') }}" enctype="multipart/form-data" class="grid gap-4 rounded-lg bg-white p-5 shadow-sm sm:grid-cols-2">
                @csrf
                <h3 class="font-semibold text-gray-900 sm:col-span-2">Ajouter un partenaire</h3>
                <div><label class="block text-sm font-medium">Nom *</label>
                    <input name="nom" required value="{{ old('nom') }}" class="mt-1 w-full rounded border-gray-300"></div>
                <div><label class="block text-sm font-medium">Site web (https://…)</label>
                    <input name="url" value="{{ old('url') }}" class="mt-1 w-full rounded border-gray-300"></div>
                <div><label class="block text-sm font-medium">Logo (JPG, PNG ou WebP, 1 Mo maximum)</label>
                    <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="mt-1 text-sm"></div>
                <div><label class="block text-sm font-medium">Ordre d'affichage</label>
                    <input name="ordre" type="number" min="0" value="{{ old('ordre', 0) }}" class="mt-1 w-full rounded border-gray-300"></div>
                <div class="sm:col-span-2"><button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Ajouter</button></div>
            </form>

            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600"><tr><th class="px-4 py-3">Logo</th><th class="px-4 py-3">Nom</th><th class="px-4 py-3">Ordre</th><th class="px-4 py-3">Visible</th><th></th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($partenaires as $partenaire)
                            <tr>
                                <td class="px-4 py-3">@if ($partenaire->urlLogo()) <img src="{{ $partenaire->urlLogo() }}" alt="" class="max-h-10"> @else — @endif</td>
                                <td class="px-4 py-3 font-medium">{{ $partenaire->nom }}</td>
                                <td class="px-4 py-3">{{ $partenaire->ordre }}</td>
                                <td class="px-4 py-3">{{ $partenaire->actif ? 'Oui' : 'Non' }}</td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.partenaires.edit', $partenaire) }}" class="text-blue-900 hover:underline">Modifier</a>
                                    <form method="POST" action="{{ route('admin.partenaires.destroy', $partenaire) }}" class="ml-3 inline" onsubmit="return confirm('Supprimer ce partenaire ?')">
                                        @csrf @method('DELETE')
                                        <button class="text-red-600 hover:underline">Supprimer</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Aucun partenaire. La rubrique n'apparaît sur l'accueil que lorsqu'au moins un partenaire est visible.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
