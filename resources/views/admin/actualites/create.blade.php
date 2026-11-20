<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Nouvelle publication</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admin.actualites.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-lg bg-white p-6 shadow-sm">
                @include('admin.actualites._form')
                <div class="flex gap-3">
                    <button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Créer (brouillon)</button>
                    <a href="{{ route('admin.actualites.index') }}" class="rounded border border-gray-300 px-5 py-2">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
