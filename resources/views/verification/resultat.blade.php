@extends('layouts.public')

@section('title', "Résultat de la vérification — CCTP CONNECT")

@section('content')
    <h1 class="text-3xl font-bold text-blue-900">Vérification d'attestation</h1>

    @if ($attestation->estValide())
        <p class="mt-4 rounded-lg border border-green-300 bg-green-50 p-4 font-semibold text-green-900">Attestation authentique et valide.</p>
    @else
        <p class="mt-4 rounded-lg border border-red-300 bg-red-50 p-4 font-semibold text-red-900">Cette attestation a été révoquée : elle n'est plus valide.</p>
    @endif

    <dl class="mt-6 max-w-xl space-y-3 rounded-lg bg-white p-6 text-sm shadow-sm">
        <div><dt class="text-slate-500">Numéro</dt><dd class="font-medium">{{ $attestation->numero }}</dd></div>
        <div><dt class="text-slate-500">Titulaire (nom masqué)</dt><dd class="font-medium">{{ $attestation->nomMasque() }}</dd></div>
        <div><dt class="text-slate-500">Formation</dt><dd class="font-medium">{{ $attestation->intitule_formation }}</dd></div>
        <div><dt class="text-slate-500">Période</dt><dd class="font-medium">Du {{ $attestation->date_debut->format('d/m/Y') }} au {{ $attestation->date_fin->format('d/m/Y') }}</dd></div>
        <div><dt class="text-slate-500">Délivrée le</dt><dd class="font-medium">{{ $attestation->delivree_le->format('d/m/Y') }}</dd></div>
    </dl>
    <p class="mt-3 max-w-xl text-xs text-slate-500">Comparez ces informations avec le document présenté. Le nom complet n'est pas affiché pour protéger les données personnelles du titulaire.</p>
@endsection
