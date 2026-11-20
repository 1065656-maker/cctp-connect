<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Mes candidatures</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-4 px-4 sm:px-6 lg:px-8">
            @forelse ($candidatures as $candidature)
                <a href="{{ route('candidatures.show', $candidature) }}" class="block rounded-lg bg-white p-5 shadow-sm hover:shadow">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-gray-900">{{ $candidature->formation->titre }}</span>
                        <span class="rounded bg-blue-50 px-2 py-1 text-xs font-medium text-blue-900">{{ $candidature->libelleStatut() }}</span>
                    </div>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $candidature->numero_dossier ? 'Dossier '.$candidature->numero_dossier : 'Numéro attribué à la soumission' }}
                    </p>
                </a>
            @empty
                <p class="rounded-lg bg-white p-8 text-center text-gray-500 shadow-sm">
                    Vous n'avez pas encore de candidature.
                    <a href="{{ route('formations.index') }}" class="text-blue-900 hover:underline">Parcourir les formations</a>
                </p>
            @endforelse
        </div>
    </div>
</x-app-layout>
