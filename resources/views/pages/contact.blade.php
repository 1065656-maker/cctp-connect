@extends('layouts.public')

@section('title', 'Contact — CCTP CONNECT')

@section('content')
    <h1 class="text-3xl font-bold text-blue-900">Contact</h1>

    <div class="mt-6 grid gap-8 lg:grid-cols-2">
        <section class="rounded-lg bg-white p-6 shadow-sm">
            <h2 class="text-xl font-semibold text-slate-900">Coordonnées</h2>
            <dl class="mt-4 space-y-3 text-sm">
                @foreach (['adresse' => 'Adresse', 'telephone' => 'Téléphone', 'email' => 'Email', 'horaires' => "Horaires d'ouverture"] as $cle => $libelle)
                    <div>
                        <dt class="text-slate-500">{{ $libelle }}</dt>
                        <dd class="font-medium">
                            @if (filled(config('cctp.contact.'.$cle)))
                                {!! nl2br(e(config('cctp.contact.'.$cle))) !!}
                            @else
                                <span class="font-normal text-slate-400">À confirmer par le CCTP</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="rounded-lg bg-white p-6 shadow-sm">
            <h2 class="text-xl font-semibold text-slate-900">Écrivez-nous</h2>

            @if (session('succes'))
                <p class="mt-4 rounded bg-green-50 p-3 text-sm text-green-800">{{ session('succes') }}</p>
            @endif

            <form method="POST" action="{{ route('contact.envoyer') }}" class="mt-4 space-y-4">
                @csrf
                {{-- Champ piège anti-robots : invisible pour les humains --}}
                <div class="hidden" aria-hidden="true">
                    <label>Ne pas remplir <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label>
                </div>

                @foreach (['nom' => ['Nom complet', 'text'], 'email' => ['Email', 'email'], 'sujet' => ['Sujet', 'text']] as $champ => [$libelle, $type])
                    <div>
                        <label for="{{ $champ }}" class="block text-sm font-medium">{{ $libelle }}</label>
                        <input id="{{ $champ }}" name="{{ $champ }}" type="{{ $type }}" value="{{ old($champ) }}" required
                               class="mt-1 w-full rounded border-slate-300">
                        @error($champ) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach

                <div>
                    <label for="message" class="block text-sm font-medium">Message</label>
                    <textarea id="message" name="message" rows="5" required class="mt-1 w-full rounded border-slate-300">{{ old('message') }}</textarea>
                    @error('message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Envoyer</button>
            </form>
        </section>
    </div>
@endsection
