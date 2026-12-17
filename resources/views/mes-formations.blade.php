<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Mes formations · <a href="{{ route('emploi-du-temps') }}" class="text-base font-normal text-blue-900 hover:underline">Mon emploi du temps</a></h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-4 px-4 sm:px-6 lg:px-8">
            @forelse ($inscriptions as $inscription)
                <article class="rounded-lg bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-gray-900"><a href="{{ route('mes-formations.show', $inscription->session) }}" class="text-blue-900 hover:underline">{{ $inscription->session->formation->titre }}</a></h3>
                    <p class="mt-1 text-sm text-gray-600">Du {{ $inscription->session->date_debut->format('d/m/Y H:i') }} au {{ $inscription->session->date_fin->format('d/m/Y H:i') }}</p>
                    @if ($inscription->session->salle)
                        <p class="text-sm text-gray-600">Lieu : {{ $inscription->session->salle->nom }}</p>
                    @endif
                    <a href="{{ route('mes-formations.show', $inscription->session) }}" class="mt-3 inline-block text-sm font-medium text-blue-900 hover:underline">Annonces et supports →</a>
                    @if ($inscription->attestation && $inscription->attestation->estValide())
                        <a href="{{ route('attestations.show', $inscription->attestation) }}" class="ml-4 mt-3 inline-block text-sm font-medium text-green-800 hover:underline">Mon attestation →</a>
                    @endif
                </article>
            @empty
                <p class="rounded-lg bg-white p-8 text-center text-gray-500 shadow-sm">Vous n'êtes inscrit à aucune formation pour le moment.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
