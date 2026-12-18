{{-- Pastille colorée du statut d'une candidature : la couleur aide à repérer d'un coup d'œil où en est le dossier --}}
@props(['candidature'])

@php
    $couleurs = [
        'brouillon' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'soumise' => 'bg-marque-50 text-marque-800 ring-marque-200',
        'en_examen' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'complement' => 'bg-orange-50 text-orange-800 ring-orange-200',
        'acceptee' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'refusee' => 'bg-red-50 text-red-700 ring-red-200',
        'liste_attente' => 'bg-violet-50 text-violet-800 ring-violet-200',
        'inscription_confirmee' => 'bg-emerald-600 text-white ring-emerald-600',
    ];
    $points = [
        'brouillon' => 'bg-slate-400', 'soumise' => 'bg-marque-500', 'en_examen' => 'bg-amber-500',
        'complement' => 'bg-orange-500', 'acceptee' => 'bg-emerald-500', 'refusee' => 'bg-red-500',
        'liste_attente' => 'bg-violet-500', 'inscription_confirmee' => 'bg-white',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'pastille ring-1 ring-inset '.($couleurs[$candidature->statut] ?? 'bg-slate-100 text-slate-700 ring-slate-200')]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $points[$candidature->statut] ?? 'bg-slate-400' }}" aria-hidden="true"></span>
    {{ $candidature->libelleStatut() }}
</span>
