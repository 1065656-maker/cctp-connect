<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Documents à télécharger</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('succes')) <p class="rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p> @endif
            @if ($errors->any())
                <div class="rounded bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $erreur) <p>{{ $erreur }}</p> @endforeach</div>
            @endif

            <form method="POST" action="{{ route('admin.documents.store') }}" enctype="multipart/form-data" class="grid gap-4 rounded-lg bg-white p-5 shadow-sm sm:grid-cols-2">
                @csrf
                <h3 class="font-semibold text-gray-900 sm:col-span-2">Publier un document</h3>
                <div><label class="block text-sm font-medium">Titre *</label>
                    <input name="titre" required value="{{ old('titre') }}" class="mt-1 w-full rounded border-gray-300"></div>
                <div><label class="block text-sm font-medium">Fichier * (PDF, Word, Excel, PowerPoint, 8 Mo maximum)</label>
                    <input type="file" name="fichier" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx" class="mt-1 text-sm"></div>
                <div class="sm:col-span-2"><label class="block text-sm font-medium">Description (facultatif)</label>
                    <input name="description" value="{{ old('description') }}" class="mt-1 w-full rounded border-gray-300"></div>
                <div class="sm:col-span-2"><button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Publier</button></div>
            </form>

            <div class="space-y-3">
                @forelse ($documents as $document)
                    <form method="POST" action="{{ route('admin.documents.update', $document) }}" class="grid gap-3 rounded-lg bg-white p-4 shadow-sm sm:grid-cols-6">
                        @csrf @method('PUT')
                        <input name="titre" value="{{ $document->titre }}" required class="rounded border-gray-300 text-sm sm:col-span-2">
                        <input name="description" value="{{ $document->description }}" class="rounded border-gray-300 text-sm sm:col-span-2">
                        <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="actif" value="1" @checked($document->actif) class="rounded border-gray-300"> Visible</label>
                        <div class="flex items-center gap-3 text-sm">
                            <button class="text-blue-900 hover:underline">Enregistrer</button>
                            <button form="suppression-{{ $document->id }}" class="text-red-600 hover:underline" onclick="return confirm('Supprimer ce document ?')">Supprimer</button>
                        </div>
                        <p class="text-xs text-gray-500 sm:col-span-6">{{ $document->nom_original }} · {{ $document->extension() }} · {{ $document->tailleLisible() }}</p>
                    </form>
                    <form id="suppression-{{ $document->id }}" method="POST" action="{{ route('admin.documents.destroy', $document) }}">@csrf @method('DELETE')</form>
                @empty
                    <p class="rounded-lg bg-white p-8 text-center text-gray-500 shadow-sm">Aucun document publié.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
