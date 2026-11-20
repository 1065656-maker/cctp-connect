<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Formateurs</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif

            <form method="POST" action="{{ route('admin.formateurs.store') }}" class="space-y-3 rounded-lg bg-white p-5 shadow-sm">
                @csrf
                <h3 class="font-semibold text-gray-900">Ajouter un formateur</h3>
                <p class="text-xs text-gray-500">La personne doit d'abord avoir créé un compte sur la plateforme. Saisissez l'email de ce compte.</p>
                <div>
                    <label class="block text-sm font-medium">Email du compte *</label>
                    <input name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded border-gray-300">
                    @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium">Spécialités</label>
                    <input name="specialites" value="{{ old('specialites') }}" class="mt-1 w-full rounded border-gray-300">
                </div>
                <button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Ajouter</button>
            </form>

            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600"><tr><th class="px-4 py-3">Nom</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Spécialités</th><th class="px-4 py-3">Sessions</th><th></th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($formateurs as $formateur)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $formateur->user->name }}</td>
                                <td class="px-4 py-3">{{ $formateur->user->email }}</td>
                                <td class="px-4 py-3">{{ $formateur->specialites ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $formateur->sessions_count }}</td>
                                <td class="px-4 py-3"><a href="{{ route('admin.formateurs.edit', $formateur) }}" class="text-blue-900 hover:underline">Modifier</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Aucun formateur pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
