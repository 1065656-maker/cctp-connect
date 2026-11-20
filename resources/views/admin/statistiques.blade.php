<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Statistiques</h2></x-slot>

    @php
        $cartes = [
            'Formations publiées' => $stats['formations_publiees'],
            'Candidatures soumises' => $stats['candidatures_total'],
            'Candidatures en attente' => $stats['candidatures_en_attente'],
            'Apprenants inscrits' => $stats['apprenants'],
            'Formateurs' => $stats['formateurs'],
            'Sessions programmées' => $stats['sessions_programmees'],
            "Taux d'acceptation" => $stats['taux_acceptation'] !== null ? $stats['taux_acceptation'].' %' : '—',
        ];
        $libellesPublic = ['etudiant' => 'Étudiants', 'professionnel' => 'Professionnels', 'autre' => 'Autres', 'non_renseigne' => 'Non renseigné'];
        $maxMois = max(1, max($stats['par_mois']));
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($cartes as $libelle => $valeur)
                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">{{ $libelle }}</p>
                        <p class="mt-1 text-3xl font-bold text-blue-900">{{ $valeur }}</p>
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-gray-500">« En attente » : dossiers soumis, en cours d'examen ou en attente de complément. Taux d'acceptation : acceptées / (acceptées + refusées).</p>

            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Inscriptions par formation</h3>
                    @php $max = max(1, (int) $stats['par_formation']->max('nb')); @endphp
                    @forelse ($stats['par_formation'] as $ligne)
                        <div class="mt-3 text-sm">
                            <div class="flex justify-between"><span>{{ $ligne->titre }}</span><span class="font-medium">{{ $ligne->nb }}</span></div>
                            <div class="mt-1 h-2 rounded bg-gray-100"><div class="h-2 rounded bg-blue-900" style="width: {{ round($ligne->nb / $max * 100) }}%"></div></div>
                        </div>
                    @empty
                        <p class="mt-3 text-sm text-gray-500">Aucune inscription pour le moment.</p>
                    @endforelse
                </section>

                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Formations les plus demandées (candidatures)</h3>
                    @php $max = max(1, (int) $stats['plus_demandees']->max('nb')); @endphp
                    @forelse ($stats['plus_demandees'] as $ligne)
                        <div class="mt-3 text-sm">
                            <div class="flex justify-between"><span>{{ $ligne->titre }}</span><span class="font-medium">{{ $ligne->nb }}</span></div>
                            <div class="mt-1 h-2 rounded bg-gray-100"><div class="h-2 rounded bg-blue-700" style="width: {{ round($ligne->nb / $max * 100) }}%"></div></div>
                        </div>
                    @empty
                        <p class="mt-3 text-sm text-gray-500">Aucune candidature soumise pour le moment.</p>
                    @endforelse
                </section>

                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Répartition étudiants / professionnels</h3>
                    @forelse ($stats['repartition_public'] as $type => $nb)
                        <p class="mt-2 flex justify-between text-sm"><span>{{ $libellesPublic[$type] ?? $type }}</span><span class="font-medium">{{ $nb }}</span></p>
                    @empty
                        <p class="mt-3 text-sm text-gray-500">Aucune candidature soumise pour le moment.</p>
                    @endforelse
                    <p class="mt-3 text-xs text-gray-500">Le profil est renseigné par le candidat dans son dossier.</p>
                </section>

                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Candidatures soumises par mois (12 derniers mois)</h3>
                    <div class="mt-4 flex h-40 items-end gap-1">
                        @foreach ($stats['par_mois'] as $mois => $nb)
                            <div class="flex flex-1 flex-col items-center justify-end" title="{{ $mois }} : {{ $nb }}">
                                <span class="text-xs text-gray-500">{{ $nb }}</span>
                                <div class="w-full rounded-t bg-blue-900" style="height: {{ $nb === 0 ? 2 : round($nb / $maxMois * 100) }}%"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-1 flex gap-1 text-[10px] text-gray-400">
                        @foreach ($stats['par_mois'] as $mois => $nb) <span class="flex-1 text-center">{{ substr($mois, 5) }}</span> @endforeach
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
