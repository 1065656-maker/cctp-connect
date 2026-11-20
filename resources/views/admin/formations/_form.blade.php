@csrf
@php
    $champs = [
        'description' => ['Description', 3],
        'objectifs' => ['Objectifs pédagogiques', 4],
        'programme' => ['Programme détaillé', 6],
        'competences' => ['Compétences acquises', 3],
        'prerequis' => ['Prérequis', 3],
    ];
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="titre" class="block text-sm font-medium">Titre *</label>
        <input id="titre" name="titre" type="text" value="{{ old('titre', $formation->titre) }}" required class="mt-1 w-full rounded border-gray-300">
        @error('titre') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="categorie_id" class="block text-sm font-medium">Catégorie *</label>
        <select id="categorie_id" name="categorie_id" required class="mt-1 w-full rounded border-gray-300">
            <option value="">Choisir…</option>
            @foreach ($categories as $categorie)
                <option value="{{ $categorie->id }}" @selected((int) old('categorie_id', $formation->categorie_id) === $categorie->id)>{{ $categorie->nom }}</option>
            @endforeach
        </select>
        @error('categorie_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="public_cible" class="block text-sm font-medium">Public cible *</label>
        <select id="public_cible" name="public_cible" class="mt-1 w-full rounded border-gray-300">
            @foreach (['tous' => 'Tous publics', 'etudiants' => 'Étudiants', 'professionnels' => 'Professionnels'] as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(old('public_cible', $formation->public_cible) === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
        @error('public_cible') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="duree_heures" class="block text-sm font-medium">Durée (heures)</label>
        <input id="duree_heures" name="duree_heures" type="number" min="1" value="{{ old('duree_heures', $formation->duree_heures) }}" class="mt-1 w-full rounded border-gray-300">
        @error('duree_heures') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="modalite" class="block text-sm font-medium">Modalité</label>
        <select id="modalite" name="modalite" class="mt-1 w-full rounded border-gray-300">
            <option value="">À confirmer</option>
            @foreach (['presentiel' => 'Présentiel', 'distance' => 'À distance', 'hybride' => 'Hybride'] as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(old('modalite', $formation->modalite) === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
        @error('modalite') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="niveau" class="block text-sm font-medium">Niveau</label>
        <select id="niveau" name="niveau" class="mt-1 w-full rounded border-gray-300">
            <option value="">À confirmer</option>
            @foreach (\App\Models\Formation::NIVEAUX as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(old('niveau', $formation->niveau) === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
        @error('niveau') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="flex items-end">
        <label class="flex items-center gap-2 text-sm font-medium">
            <input type="checkbox" name="mise_en_avant" value="1" @checked(old('mise_en_avant', $formation->mise_en_avant)) class="rounded border-gray-300">
            Mettre « à la une » dans le catalogue et sur l'accueil
        </label>
    </div>

    <div>
        <label for="cout" class="block text-sm font-medium">Coût (FCFA)</label>
        <input id="cout" name="cout" type="number" min="0" step="1" value="{{ old('cout', $formation->cout !== null ? (int) $formation->cout : '') }}" class="mt-1 w-full rounded border-gray-300">
        <p class="mt-1 text-xs text-gray-500">Laissez vide tant que le tarif n'est pas confirmé : il ne sera pas affiché au public.</p>
        @error('cout') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    @foreach ($champs as $nom => [$libelle, $lignes])
        <div class="sm:col-span-2">
            <label for="{{ $nom }}" class="block text-sm font-medium">{{ $libelle }}</label>
            <textarea id="{{ $nom }}" name="{{ $nom }}" rows="{{ $lignes }}" class="mt-1 w-full rounded border-gray-300">{{ old($nom, $formation->$nom) }}</textarea>
            @error($nom) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    @endforeach
</div>
