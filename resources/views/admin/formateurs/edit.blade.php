<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Formateur : {{ $formateur->user->name }}</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admin.formateurs.update', $formateur) }}" class="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                @csrf @method('PUT')
                <div>
                    <label class="block text-sm font-medium">Spécialités</label>
                    <input name="specialites" value="{{ old('specialites', $formateur->specialites) }}" class="mt-1 w-full rounded border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium">Biographie</label>
                    <textarea name="biographie" rows="5" class="mt-1 w-full rounded border-gray-300">{{ old('biographie', $formateur->biographie) }}</textarea>
                </div>
                <div class="flex gap-3">
                    <button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Enregistrer</button>
                    <a href="{{ route('admin.formateurs.index') }}" class="rounded border border-gray-300 px-5 py-2">Retour</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
