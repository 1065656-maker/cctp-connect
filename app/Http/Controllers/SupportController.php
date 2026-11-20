<?php

namespace App\Http\Controllers;

use App\Models\SessionFormation;
use App\Models\SupportPedagogique;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupportController extends Controller
{
    /** Téléchargement protégé : formateur de la session, personnel de gestion, ou apprenant inscrit. */
    public function telecharger(SessionFormation $session, SupportPedagogique $support): StreamedResponse
    {
        Gate::authorize('consulter', $session);
        abort_unless($support->session_id === $session->id, 404);

        return Storage::disk('local')->download($support->chemin_prive, $support->nom_original);
    }
}
