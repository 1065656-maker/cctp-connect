<?php

namespace App\Http\Controllers;

use App\Models\Actualite;
use App\Models\SessionFormation;
use Illuminate\View\View;

class CalendrierController extends Controller
{
    public function index(): View
    {
        $sessions = SessionFormation::ouvertesAVenir()
            ->whereHas('formation', fn ($f) => $f->publiee())
            ->with(['formation', 'salle'])
            ->orderBy('date_debut')
            ->get()
            ->groupBy(fn ($s) => ucfirst($s->date_debut->locale('fr')->translatedFormat('F Y')));

        $evenements = Actualite::publiee()->whereNotNull('date_evenement')
            ->where('date_evenement', '>=', now())->orderBy('date_evenement')->get();

        return view('pages.calendrier', ['sessionsParMois' => $sessions, 'evenements' => $evenements]);
    }
}
