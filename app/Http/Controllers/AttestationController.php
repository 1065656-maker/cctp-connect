<?php

namespace App\Http\Controllers;

use App\Models\Attestation;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttestationController extends Controller
{
    /** Attestation imprimable (le navigateur permet « Enregistrer en PDF »). */
    public function show(Attestation $attestation): View
    {
        Gate::authorize('view', $attestation);

        return view('attestations.show', ['attestation' => $attestation]);
    }
}
