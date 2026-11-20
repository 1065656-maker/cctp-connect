@extends('layouts.public')

@section('title', 'À propos du CCTP — CCTP CONNECT')

@section('content')
    <h1 class="text-3xl font-bold text-blue-900">À propos du CCTP</h1>
    <p class="mt-2 text-slate-600">{{ config('cctp.nom') }}, rattaché au {{ config('cctp.rattachement') }}.</p>

    <div class="mt-8 space-y-6">
        @foreach ([
            'historique' => 'Historique',
            'missions' => 'Missions',
            'vision' => 'Vision',
            'objectifs' => 'Objectifs',
            'domaines' => "Domaines d'intervention",
            'infrastructures' => 'Infrastructures',
            'equipe' => 'Équipe et organisation',
        ] as $cle => $titre)
            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold text-slate-900">{{ $titre }}</h2>
                @if (filled(config('cctp.a_propos.'.$cle)))
                    <p class="mt-2 leading-relaxed text-slate-700">{!! nl2br(e(config('cctp.a_propos.'.$cle))) !!}</p>
                @else
                    <p class="mt-2 rounded border border-dashed border-slate-300 p-3 text-sm text-slate-500">
                        Contenu à fournir par le CCTP.
                    </p>
                @endif
            </section>
        @endforeach
    </div>
@endsection
