@extends('layouts.public')

@section('title', 'Mentions légales — CCTP CONNECT')

@section('content')
    @php $val = fn ($v) => filled($v) ? e($v) : '<span class="text-slate-400">À confirmer par le CCTP</span>'; @endphp

    <h1 class="text-3xl font-bold text-blue-900">Mentions légales</h1>
    @unless (config('legal.valide'))
        <p class="mt-4 rounded border border-yellow-300 bg-yellow-50 p-3 text-sm text-yellow-800">Ce texte n'a pas encore été validé par le service juridique du CCTP. Les informations marquées « à confirmer » seront complétées par le Centre.</p>
    @endunless

    <div class="mt-6 space-y-6 rounded-lg bg-white p-6 shadow-sm">
        <section>
            <h2 class="text-xl font-semibold text-slate-900">Éditeur du site</h2>
            <dl class="mt-2 space-y-1 text-sm">
                <div><dt class="inline text-slate-500">Nom : </dt><dd class="inline font-medium">{!! $val(config('legal.editeur.nom') ?: config('cctp.nom')) !!}</dd></div>
                <div><dt class="inline text-slate-500">Rattachement : </dt><dd class="inline font-medium">{!! $val(config('cctp.rattachement')) !!}</dd></div>
                <div><dt class="inline text-slate-500">Adresse : </dt><dd class="inline font-medium">{!! $val(config('legal.editeur.adresse') ?: config('cctp.contact.adresse')) !!}</dd></div>
                <div><dt class="inline text-slate-500">Email : </dt><dd class="inline font-medium">{!! $val(config('legal.editeur.email') ?: config('cctp.contact.email')) !!}</dd></div>
                <div><dt class="inline text-slate-500">Téléphone : </dt><dd class="inline font-medium">{!! $val(config('legal.editeur.telephone') ?: config('cctp.contact.telephone')) !!}</dd></div>
            </dl>
        </section>

        <section>
            <h2 class="text-xl font-semibold text-slate-900">Directeur de la publication</h2>
            <p class="mt-2 text-sm font-medium">{!! $val(config('legal.directeur_publication')) !!}</p>
        </section>

        <section>
            <h2 class="text-xl font-semibold text-slate-900">Hébergement</h2>
            <dl class="mt-2 space-y-1 text-sm">
                <div><dt class="inline text-slate-500">Hébergeur : </dt><dd class="inline font-medium">{!! $val(config('legal.hebergeur.nom')) !!}</dd></div>
                <div><dt class="inline text-slate-500">Adresse : </dt><dd class="inline font-medium">{!! $val(config('legal.hebergeur.adresse')) !!}</dd></div>
            </dl>
        </section>

        <section>
            <h2 class="text-xl font-semibold text-slate-900">Données personnelles</h2>
            <p class="mt-2 text-sm text-slate-700">Le traitement des données personnelles est décrit dans la <a href="{{ route('legal.confidentialite') }}" class="text-blue-900 underline">politique de confidentialité</a>.</p>
        </section>
    </div>
@endsection
