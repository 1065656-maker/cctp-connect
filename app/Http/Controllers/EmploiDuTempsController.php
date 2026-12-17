<?php

namespace App\Http\Controllers;

use App\Services\EmploiDuTemps;
use App\Services\IcsCalendrier;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Emploi du temps de l'apprenant connecté : uniquement les séances de ses inscriptions confirmées. */
class EmploiDuTempsController extends Controller
{
    public function index(Request $request, EmploiDuTemps $emploi): View
    {
        $passees = $request->boolean('passees');

        return view('emploi-du-temps.apprenant', [
            'seances' => $emploi->seancesApprenant($request->user(), $passees),
            'sansSeances' => $emploi->sessionsSansSeancesApprenant($request->user()),
            'passees' => $passees,
        ]);
    }

    public function ics(Request $request, EmploiDuTemps $emploi, IcsCalendrier $ics): Response
    {
        $contenu = $ics->generer($emploi->seancesApprenant($request->user()), 'CCTP - Mon emploi du temps');

        return response($contenu, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="emploi-du-temps.ics"',
        ]);
    }
}
