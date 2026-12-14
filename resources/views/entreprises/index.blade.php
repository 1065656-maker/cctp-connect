@extends('layouts.public')

@section('title', 'Entreprises et professionnels — CCTP CONNECT')

@section('content')
    <h1 class="text-3xl font-bold text-blue-900">Entreprises et professionnels</h1>
    <p class="mt-2 max-w-3xl text-slate-600">Vous souhaitez former vos équipes, obtenir un devis ou être accompagné dans un projet de formation ? Décrivez-nous votre besoin : le Centre vous répondra.</p>

    @if (session('reference'))
        <div class="mt-6 rounded-lg border border-green-300 bg-green-50 p-4 text-green-900">
            <p class="font-semibold">Votre demande a bien été envoyée.</p>
            <p class="mt-1 text-sm">Numéro de référence : <strong>{{ session('reference') }}</strong>. Conservez-le pour tout échange avec le Centre.</p>
        </div>
    @endif

    <section class="mt-8">
        <h2 class="text-xl font-semibold text-slate-900">Nos services</h2>
        @if (! empty(config('entreprises.services')))
            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (config('entreprises.services') as $service)
                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <h3 class="font-semibold text-slate-900">{{ $service['titre'] }}</h3>
                        <p class="mt-2 text-sm text-slate-600">{{ $service['texte'] }}</p>
                    </div>
                @endforeach
            </div>
        @else
            <p class="mt-3 rounded border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-500">Description des services à fournir par le CCTP.</p>
        @endif
    </section>

    <form method="POST" action="{{ route('entreprises.envoyer') }}" class="mt-10 space-y-5 rounded-lg bg-white p-6 shadow-sm">
        @csrf
        <h2 class="text-xl font-semibold text-slate-900">Votre demande</h2>

        @if ($errors->any())
            <div class="rounded bg-red-50 p-3 text-sm text-red-700">
                <p class="font-medium">Merci de corriger les points suivants :</p>
                <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $erreur) <li>{{ $erreur }}</li> @endforeach</ul>
            </div>
        @endif

        {{-- Champ piège anti-robots : invisible pour les humains --}}
        <div class="hidden" aria-hidden="true"><label>Ne pas remplir <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="type_demande" class="block text-sm font-medium">Nature de la demande *</label>
                <select id="type_demande" name="type_demande" class="mt-1 w-full rounded border-slate-300">
                    @foreach (\App\Models\DemandeEntreprise::TYPES as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(old('type_demande', 'formation_sur_mesure') === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </div>

            @foreach ([
                'entreprise' => ["Nom de l'entreprise", 'text', 'organization'],
                'secteur' => ["Secteur d'activité", 'text', ''],
                'responsable' => ['Nom du responsable', 'text', 'name'],
                'email' => ['Adresse email', 'email', 'email'],
                'telephone' => ['Téléphone', 'tel', 'tel'],
            ] as $champ => [$libelle, $type, $auto])
                <div>
                    <label for="{{ $champ }}" class="block text-sm font-medium">{{ $libelle }} *</label>
                    <input id="{{ $champ }}" name="{{ $champ }}" type="{{ $type }}" value="{{ old($champ) }}" required @if ($auto) autocomplete="{{ $auto }}" @endif
                           class="mt-1 w-full rounded border-slate-300">
                </div>
            @endforeach

            <div>
                <label for="domaine" class="block text-sm font-medium">Domaine de formation souhaité *</label>
                <input id="domaine" name="domaine" list="liste-domaines" value="{{ old('domaine') }}" required class="mt-1 w-full rounded border-slate-300">
                <datalist id="liste-domaines">@foreach ($domaines as $domaine) <option value="{{ $domaine }}"> @endforeach</datalist>
            </div>

            <div>
                <label for="nombre_participants" class="block text-sm font-medium">Nombre de participants *</label>
                <input id="nombre_participants" name="nombre_participants" type="number" min="1" max="1000" value="{{ old('nombre_participants') }}" required class="mt-1 w-full rounded border-slate-300">
            </div>

            <div>
                <label for="modalite" class="block text-sm font-medium">Modalité souhaitée *</label>
                <select id="modalite" name="modalite" class="mt-1 w-full rounded border-slate-300">
                    @foreach (\App\Models\DemandeEntreprise::MODALITES as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(old('modalite', 'a_definir') === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="objectifs" class="block text-sm font-medium">Objectifs recherchés *</label>
                <textarea id="objectifs" name="objectifs" rows="4" required class="mt-1 w-full rounded border-slate-300">{{ old('objectifs') }}</textarea>
            </div>

            <div class="sm:col-span-2">
                <label for="message" class="block text-sm font-medium">Message complémentaire</label>
                <textarea id="message" name="message" rows="3" class="mt-1 w-full rounded border-slate-300">{{ old('message') }}</textarea>
            </div>
        </div>

        <label class="flex items-start gap-2 text-sm text-slate-600">
            <input type="checkbox" name="consentement" value="1" required @checked(old('consentement')) class="mt-1 rounded border-slate-300">
            <span>J'accepte que les informations saisies soient utilisées par le CCTP pour traiter ma demande et me recontacter. *</span>
        </label>

        <button type="submit" class="rounded bg-blue-900 px-6 py-3 font-semibold text-white hover:bg-blue-800">Envoyer ma demande</button>
    </form>
@endsection
