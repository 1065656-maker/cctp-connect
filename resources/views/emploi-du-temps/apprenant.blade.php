<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Mon emploi du temps</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @include('emploi-du-temps._liste', ['routeIndex' => 'emploi-du-temps', 'routeIcs' => 'emploi-du-temps.ics'])
            <a href="{{ route('mes-formations') }}" class="mt-8 inline-block text-sm text-blue-900 hover:underline">← Mes formations</a>
        </div>
    </div>
</x-app-layout>
