<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Modifier la salle</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admin.salles.update', $salle) }}" class="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                @csrf @method('PUT')
                <div>
                    <label class="block text-sm font-medium">Nom *</label>
                    <input name="nom" value="{{ old('nom', $salle->nom) }}" required class="mt-1 w-full rounded border-gray-300">
                    @error('nom') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium">Capacité *</label>
                    <input name="capacite" type="number" min="1" value="{{ old('capacite', $salle->capacite) }}" required class="mt-1 w-full rounded border-gray-300">
                    @error('capacite') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium">Localisation</label>
                    <input name="localisation" value="{{ old('localisation', $salle->localisation) }}" class="mt-1 w-full rounded border-gray-300">
                </div>
                <div class="flex gap-3">
                    <button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Enregistrer</button>
                    <a href="{{ route('admin.salles.index') }}" class="rounded border border-gray-300 px-5 py-2">Retour</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
