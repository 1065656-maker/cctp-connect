<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Modifier : {{ $partenaire->nom }}</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="mb-4 rounded bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $erreur) <p>{{ $erreur }}</p> @endforeach</div>
            @endif
            <form method="POST" action="{{ route('admin.partenaires.update', $partenaire) }}" enctype="multipart/form-data" class="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                @csrf @method('PUT')
                <div><label class="block text-sm font-medium">Nom *</label>
                    <input name="nom" required value="{{ old('nom', $partenaire->nom) }}" class="mt-1 w-full rounded border-gray-300"></div>
                <div><label class="block text-sm font-medium">Site web (https://…)</label>
                    <input name="url" value="{{ old('url', $partenaire->url) }}" class="mt-1 w-full rounded border-gray-300"></div>
                <div>
                    <label class="block text-sm font-medium">Logo (JPG, PNG ou WebP, 1 Mo maximum)</label>
                    <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="mt-1 text-sm">
                    @if ($partenaire->urlLogo())
                        <div class="mt-2 flex items-center gap-4">
                            <img src="{{ $partenaire->urlLogo() }}" alt="" class="max-h-12">
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="supprimer_logo" value="1" class="rounded border-gray-300"> Supprimer le logo</label>
                        </div>
                    @endif
                </div>
                <div><label class="block text-sm font-medium">Ordre d'affichage</label>
                    <input name="ordre" type="number" min="0" value="{{ old('ordre', $partenaire->ordre) }}" class="mt-1 w-full rounded border-gray-300"></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="actif" value="1" @checked(old('actif', $partenaire->actif)) class="rounded border-gray-300"> Visible sur l'accueil</label>
                <div class="flex gap-3">
                    <button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Enregistrer</button>
                    <a href="{{ route('admin.partenaires.index') }}" class="rounded border border-gray-300 px-5 py-2">Retour</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
