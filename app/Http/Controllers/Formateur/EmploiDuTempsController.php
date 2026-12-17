<?php

namespace App\Http\Controllers\Formateur;

use App\Http\Controllers\Controller;
use App\Services\EmploiDuTemps;
use App\Services\IcsCalendrier;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Emploi du temps du formateur connecté : uniquement les séances des sessions qui lui sont attribuées. */
class EmploiDuTempsController extends Controller
{
    public function index(Request $request, EmploiDuTemps $emploi): View
    {
        $passees = $request->boolean('passees');
        $seances = $emploi->seancesFormateur($request->user(), $passees);

        return view('emploi-du-temps.formateur', [
            'seances' => $seances,
            'sansSeances' => $emploi->sessionsSansSeancesFormateur($request->user()),
            'participants' => $emploi->participantsParSession($seances),
            'passees' => $passees,
        ]);
    }

    public function ics(Request $request, EmploiDuTemps $emploi, IcsCalendrier $ics): Response
    {
        $contenu = $ics->generer($emploi->seancesFormateur($request->user()), 'CCTP - Mes séances de formation');

        return response($contenu, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="mes-seances.ics"',
        ]);
    }
}
