<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\EnvoyerEmailCandidature;
use App\Models\EmailLog;
use App\Models\LogActivite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = EmailLog::with('candidature');

        $statut = $request->string('statut')->toString();
        if (in_array($statut, ['en_attente', 'envoye', 'echoue'], true)) {
            $query->where('statut_envoi', $statut);
        }

        return view('admin.emails.index', [
            'emails' => $query->orderByDesc('id')->paginate(25)->withQueryString(),
            'echoues' => EmailLog::where('statut_envoi', 'echoue')->count(),
        ]);
    }

    /** Relance l'envoi d'un email échoué (jamais d'un email déjà envoyé). */
    public function reessayer(Request $request, EmailLog $emailLog): RedirectResponse
    {
        if ($emailLog->statut_envoi !== 'echoue') {
            return back()->withErrors(['email' => "Seul un envoi échoué peut être relancé."]);
        }

        $emailLog->update(['statut_envoi' => 'en_attente', 'erreur' => null]);
        EnvoyerEmailCandidature::dispatch($emailLog->id);
        LogActivite::enregistrer($request->user(), 'email.relance', $emailLog, $request->ip());

        return back()->with('succes', "Nouvel essai d'envoi lancé.");
    }
}
