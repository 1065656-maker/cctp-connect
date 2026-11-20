@extends('layouts.public')

@section('title', "Vérifier une attestation — CCTP CONNECT")

@section('content')
    <h1 class="text-3xl font-bold text-blue-900">Vérifier une attestation</h1>
    <p class="mt-2 max-w-2xl text-slate-600">Scannez le QR code imprimé sur l'attestation, ou saisissez ici le code de vérification (32 caractères) qui y figure.</p>

    <form method="POST" action="{{ route('verification.rechercher') }}" class="mt-6 max-w-xl space-y-3 rounded-lg bg-white p-6 shadow-sm">
        @csrf
        <label for="code" class="block text-sm font-medium">Code de vérification</label>
        <input id="code" name="code" value="{{ old('code') }}" required autocomplete="off" class="w-full rounded border-slate-300 font-mono">
        @error('code') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        <button class="rounded bg-blue-900 px-5 py-2 font-medium text-white hover:bg-blue-800">Vérifier</button>
    </form>
@endsection
