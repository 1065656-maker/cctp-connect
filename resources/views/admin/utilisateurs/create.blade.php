<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Nouveau compte</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admin.utilisateurs.store') }}" class="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                @csrf
                @if ($errors->any())
                    <div class="rounded bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $erreur) <p>{{ $erreur }}</p> @endforeach</div>
                @endif
                <p class="text-sm text-gray-600">Aucun mot de passe n'est saisi ici : la personne reçoit un email avec un lien pour définir le sien.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="block text-sm font-medium">Prénom *</label>
                        <input name="prenom" required value="{{ old('prenom') }}" class="mt-1 w-full rounded border-gray-300"></div>
                    <div><label class="block text-sm font-medium">Nom *</label>
                        <input name="nom" required value="{{ old('nom') }}" class="mt-1 w-full rounded border-gray-300"></div>
                </div>
                <div><label class="block text-sm font-medium">Adresse email *</label>
                    <input name="email" type="email" required value="{{ old('email') }}" class="mt-1 w-full rounded border-gray-300"></div>
                <div>
                    <label class="block text-sm font-medium">Rôle *</label>
                    <select name="role" class="mt-1 w-full rounded border-gray-300">
                        @foreach ($libellesRoles as $code => $libelle)
                            <option value="{{ $code }}" @selected(old('role') === $code)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Pour un formateur, utilisez la page « Formateurs ».</p>
                </div>
                <div class="flex gap-3">
                    <button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Créer le compte</button>
                    <a href="{{ route('admin.utilisateurs.index') }}" class="rounded border border-gray-300 px-5 py-2">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
