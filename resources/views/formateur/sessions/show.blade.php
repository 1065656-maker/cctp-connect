<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $session->formation->titre }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif
            @if ($errors->any())
                <div class="rounded bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $erreur) <p>{{ $erreur }}</p> @endforeach</div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm text-sm">
                <p>{{ $session->date_debut->format('d/m/Y H:i') }} → {{ $session->date_fin->format('d/m/Y H:i') }}
                    @if ($session->salle) · Salle : {{ $session->salle->nom }} @endif</p>
                <p class="text-gray-600">{{ $participants->count() }} participant(s) sur {{ $session->capacite_max }} places</p>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Calendrier des séances</h3>
                <ul class="mt-3 divide-y divide-gray-100 text-sm">
                    @forelse ($seances as $seance)
                        <li class="py-2">{{ $seance->jour()->format('d/m/Y') }} · {{ $seance->plage() }} ({{ \App\Models\Seance::formaterMinutes($seance->duree_minutes) }}){{ $seance->theme ? ' : '.$seance->theme : '' }}</li>
                    @empty
                        <li class="py-2 text-gray-500">Aucune séance programmée pour le moment. La session a lieu du {{ $session->date_debut->format('d/m/Y') }} au {{ $session->date_fin->format('d/m/Y') }}.</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Participants</h3>
                <ul class="mt-3 divide-y divide-gray-100 text-sm">
                    @forelse ($participants as $inscription)
                        <li class="py-2">{{ $inscription->user->name }} <span class="text-gray-500">— {{ $inscription->user->email }}</span></li>
                    @empty
                        <li class="py-2 text-gray-500">Aucun participant inscrit pour le moment.</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Annonces</h3>
                <form method="POST" action="{{ route('formateur.annonces.store', $session) }}" class="mt-3 space-y-3">
                    @csrf
                    <input name="titre" placeholder="Titre" required value="{{ old('titre') }}" class="w-full rounded border-gray-300">
                    <textarea name="contenu" rows="3" placeholder="Message pour les participants" required class="w-full rounded border-gray-300">{{ old('contenu') }}</textarea>
                    <button class="rounded bg-blue-900 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">Publier l'annonce</button>
                </form>
                @foreach ($annonces as $annonce)
                    <article class="mt-4 border-l-4 border-blue-900 pl-4 text-sm">
                        <p class="font-medium">{{ $annonce->titre }} <span class="text-xs font-normal text-gray-400">— {{ $annonce->created_at->format('d/m/Y H:i') }}</span></p>
                        <p class="mt-1 text-gray-700">{!! nl2br(e($annonce->contenu)) !!}</p>
                        <form method="POST" action="{{ route('formateur.annonces.destroy', [$session, $annonce]) }}" class="mt-1" data-confirmer="Supprimer cette annonce ?">
                            @csrf @method('DELETE')
                            <button class="text-xs text-red-600 hover:underline">Supprimer</button>
                        </form>
                    </article>
                @endforeach
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-gray-900">Supports pédagogiques</h3>
                <p class="mt-1 text-xs text-gray-500">PDF, Word, PowerPoint, Excel, JPG ou PNG, 20 Mo maximum. Visibles uniquement des participants inscrits.</p>
                <form method="POST" action="{{ route('formateur.supports.store', $session) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-3">
                    @csrf
                    <input name="titre" placeholder="Titre du support" required value="{{ old('titre') }}" class="rounded border-gray-300">
                    <input type="file" name="fichier" required class="text-sm">
                    <button class="rounded bg-blue-900 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">Publier</button>
                </form>
                <ul class="mt-4 divide-y divide-gray-100 text-sm">
                    @foreach ($supports as $support)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <a href="{{ route('supports.telecharger', [$session, $support]) }}" class="text-blue-900 hover:underline">{{ $support->titre }} ({{ $support->nom_original }})</a>
                            <form method="POST" action="{{ route('formateur.supports.destroy', [$session, $support]) }}" data-confirmer="Supprimer ce support ?">
                                @csrf @method('DELETE')
                                <button class="text-xs text-red-600 hover:underline">Supprimer</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </section>

            <a href="{{ route('formateur.sessions.index') }}" class="inline-block text-sm text-blue-900 hover:underline">← Mes sessions</a>
        </div>
    </div>
</x-app-layout>
