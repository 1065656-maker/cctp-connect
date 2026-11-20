@csrf
@if ($errors->any())
    <div class="rounded bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $erreur) <p>{{ $erreur }}</p> @endforeach</div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium">Titre *</label>
        <input name="titre" required value="{{ old('titre', $actualite->titre) }}" class="mt-1 w-full rounded border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium">Type *</label>
        <select name="type" class="mt-1 w-full rounded border-gray-300">
            @foreach (\App\Models\Actualite::TYPES as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(old('type', $actualite->type) === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium">Date de l'événement</label>
        <input type="datetime-local" name="date_evenement" value="{{ old('date_evenement', $actualite->date_evenement?->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded border-gray-300">
        <p class="mt-1 text-xs text-gray-500">Obligatoire pour un événement, une conférence, un atelier ou un séminaire.</p>
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium">Contenu *</label>
        <textarea name="contenu" rows="10" required class="mt-1 w-full rounded border-gray-300">{{ old('contenu', $actualite->contenu) }}</textarea>
        <p class="mt-1 text-xs text-gray-500">Texte simple : les retours à la ligne sont conservés, le HTML n'est pas interprété.</p>
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium">Image (JPG, PNG ou WebP, 2 Mo maximum)</label>
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="mt-1 text-sm">
        @if ($actualite->urlImage())
            <img src="{{ $actualite->urlImage() }}" alt="" class="mt-2 h-24 rounded">
        @endif
    </div>
</div>
