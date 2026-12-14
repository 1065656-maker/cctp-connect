<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Informations du Centre</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif
            @if ($errors->any())
                <div class="rounded bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $erreur) <p>{{ $erreur }}</p> @endforeach</div>
            @endif

            <p class="rounded bg-blue-50 p-3 text-sm text-blue-900">Saisissez uniquement des informations <strong>officielles</strong>. Un champ laissé vide s'affiche « à confirmer par le CCTP » sur le site. Ces informations alimentent la page d'accueil, « À propos », « Contact », le pied de page, les emails et les mentions légales.</p>

            <form method="POST" action="{{ route('admin.contenus.update') }}" class="space-y-5 rounded-lg bg-white p-6 shadow-sm">
                @csrf @method('PUT')
                @foreach ($champs as $champ)
                    <div>
                        <label for="{{ $champ['nom'] }}" class="block text-sm font-medium text-gray-700">{{ $champ['libelle'] }}</label>
                        @if ($champ['type'] === 'textarea')
                            <textarea id="{{ $champ['nom'] }}" name="{{ $champ['nom'] }}" rows="{{ $champ['max'] > 1000 ? 5 : 3 }}" maxlength="{{ $champ['max'] }}" class="mt-1 w-full rounded border-gray-300">{{ old($champ['nom'], $champ['valeur']) }}</textarea>
                        @else
                            <input id="{{ $champ['nom'] }}" name="{{ $champ['nom'] }}" type="{{ $champ['type'] }}" maxlength="{{ $champ['max'] }}" value="{{ old($champ['nom'], $champ['valeur']) }}" class="mt-1 w-full rounded border-gray-300">
                        @endif
                    </div>
                @endforeach
                <button class="rounded bg-blue-900 px-6 py-2 font-medium text-white hover:bg-blue-800">Enregistrer</button>
            </form>
        </div>
    </div>
</x-app-layout>
