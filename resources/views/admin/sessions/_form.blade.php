@csrf
@if ($errors->any())
    <div class="rounded bg-red-50 p-3 text-sm text-red-700">
        @foreach ($errors->all() as $erreur) <p>{{ $erreur }}</p> @endforeach
    </div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium">Formation *</label>
        <select name="formation_id" required class="mt-1 w-full rounded border-gray-300">
            <option value="">Choisir…</option>
            @foreach ($formations as $formation)
                <option value="{{ $formation->id }}" @selected((int) old('formation_id', $session->formation_id) === $formation->id)>{{ $formation->titre }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium">Nom ou référence de la session</label>
        <input name="reference" maxlength="40" value="{{ old('reference', $session->reference) }}" placeholder="Générée automatiquement si vide" class="mt-1 w-full rounded border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium">Modalité *</label>
        <select name="modalite" class="mt-1 w-full rounded border-gray-300">
            @foreach (\App\Models\Formation::MODALITES as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(old('modalite', $session->modalite ?? 'presentiel') === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium">Début (date et heure) *</label>
        <input type="datetime-local" name="date_debut" required value="{{ old('date_debut', $session->date_debut?->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium">Fin (date et heure) *</label>
        <input type="datetime-local" name="date_fin" required value="{{ old('date_fin', $session->date_fin?->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium">Formateur</label>
        <select name="formateur_id" class="mt-1 w-full rounded border-gray-300">
            <option value="">À désigner</option>
            @foreach ($formateurs as $formateur)
                <option value="{{ $formateur->id }}" @selected((int) old('formateur_id', $session->formateur_id) === $formateur->id)>{{ $formateur->user->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium">Salle</label>
        <select name="salle_id" class="mt-1 w-full rounded border-gray-300">
            <option value="">À désigner</option>
            @foreach ($salles as $salle)
                <option value="{{ $salle->id }}" @selected((int) old('salle_id', $session->salle_id) === $salle->id)>{{ $salle->nom }} ({{ $salle->capacite }} places)</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium">Lieu précis, lien de visioconférence ou plateforme</label>
        <input name="lieu" maxlength="255" value="{{ old('lieu', $session->lieu) }}" class="mt-1 w-full rounded border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium">Capacité maximale *</label>
        <input type="number" name="capacite_max" min="1" required value="{{ old('capacite_max', $session->capacite_max) }}" class="mt-1 w-full rounded border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium">Statut *</label>
        <select name="statut" class="mt-1 w-full rounded border-gray-300">
            @foreach (\App\Models\SessionFormation::STATUTS as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(old('statut', $session->statut) === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Le public voit les sessions « ouvertes aux inscriptions » et « complètes ». Les heures se répartissent ensuite en séances.</p>
    </div>
</div>
