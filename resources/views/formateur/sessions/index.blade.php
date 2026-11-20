<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Espace formateur : mes sessions</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-4 px-4 sm:px-6 lg:px-8">
            @forelse ($sessions as $session)
                <a href="{{ route('formateur.sessions.show', $session) }}" class="block rounded-lg bg-white p-5 shadow-sm hover:shadow">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-gray-900">{{ $session->formation->titre }}</span>
                        <span class="rounded bg-blue-50 px-2 py-1 text-xs font-medium text-blue-900">{{ $session->libelleStatut() }}</span>
                    </div>
                    <p class="mt-1 text-sm text-gray-600">{{ $session->date_debut->format('d/m/Y H:i') }} → {{ $session->date_fin->format('d/m/Y H:i') }}
                        @if ($session->salle) · {{ $session->salle->nom }} @endif</p>
                </a>
            @empty
                <p class="rounded-lg bg-white p-8 text-center text-gray-500 shadow-sm">Aucune session ne vous est attribuée pour le moment.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
