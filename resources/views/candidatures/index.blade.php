<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Mes candidatures</h2>
            <a href="{{ route('formations.index') }}" class="btn-secondaire"><x-icone nom="catalogue" class="h-4 w-4" /> Nouvelle candidature</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-3 px-4 sm:px-6 lg:px-8">
            @if (session('succes'))
                <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('succes') }}</p>
            @endif

            @forelse ($candidatures as $candidature)
                <a href="{{ route('candidatures.show', $candidature) }}" class="carte-interactive group flex items-center gap-4 p-5">
                    <span class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-marque-50 text-marque-800 sm:flex"><x-icone nom="dossier" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-bold text-gray-900 group-hover:text-marque-800">{{ $candidature->formation->titre }}</span>
                        <span class="mt-1 block text-sm text-gray-500">
                            {{ $candidature->numero_dossier ? 'Dossier '.$candidature->numero_dossier : 'Numéro attribué à la soumission' }}
                            · mis à jour {{ $candidature->updated_at->locale('fr')->diffForHumans() }}
                        </span>
                        @if ($candidature->estModifiable())
                            <span class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-or-700">
                                <x-icone nom="alerte" class="h-3.5 w-3.5" /> {{ $candidature->statut === 'complement' ? 'Complément à fournir' : 'À finaliser et soumettre' }}
                            </span>
                        @endif
                    </span>
                    <x-statut-candidature :candidature="$candidature" class="shrink-0" />
                    <x-icone nom="fleche-droite" class="hidden h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-marque-700 sm:block" />
                </a>
            @empty
                <div class="vide">
                    <x-icone nom="dossier" class="mx-auto h-8 w-8 text-slate-300" />
                    <p class="mt-3 font-semibold text-slate-700">Vous n'avez pas encore de candidature.</p>
                    <p class="mt-1">Choisissez une formation pour démarrer votre dossier.</p>
                    <a href="{{ route('formations.index') }}" class="btn-primaire mt-5">Parcourir les formations</a>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
