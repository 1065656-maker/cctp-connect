<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Salles</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif

            <form method="POST" action="{{ route('admin.salles.store') }}" class="grid gap-3 rounded-lg bg-white p-5 shadow-sm sm:grid-cols-4">
                @csrf
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium">Nom de la salle *</label>
                    <input name="nom" value="{{ old('nom') }}" required class="mt-1 w-full rounded border-gray-300">
                    @error('nom') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium">Capacité *</label>
                    <input name="capacite" type="number" min="1" value="{{ old('capacite') }}" required class="mt-1 w-full rounded border-gray-300">
                    @error('capacite') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium">Localisation</label>
                    <input name="localisation" value="{{ old('localisation') }}" class="mt-1 w-full rounded border-gray-300">
                </div>
                <div class="sm:col-span-4"><button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Ajouter la salle</button></div>
            </form>

            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600"><tr><th class="px-4 py-3">Salle</th><th class="px-4 py-3">Capacité</th><th class="px-4 py-3">Localisation</th><th class="px-4 py-3">Sessions</th><th></th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($salles as $salle)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $salle->nom }}</td>
                                <td class="px-4 py-3">{{ $salle->capacite }}</td>
                                <td class="px-4 py-3">{{ $salle->localisation ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $salle->sessions_count }}</td>
                                <td class="px-4 py-3"><a href="{{ route('admin.salles.edit', $salle) }}" class="text-blue-900 hover:underline">Modifier</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Aucune salle enregistrée.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
