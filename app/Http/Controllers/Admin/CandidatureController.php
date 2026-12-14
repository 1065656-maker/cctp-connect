<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidature;
use App\Models\Formation;
use App\Models\LogActivite;
use App\Models\SessionFormation;
use App\Notifications\StatutCandidatureChange;
use App\Services\CandidatureMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CandidatureController extends Controller
{
    public function index(Request $request): View
    {
        // Les brouillons restent privés : le personnel ne voit que les dossiers soumis.
        $query = Candidature::with(['user', 'formation'])->where('statut', '!=', 'brouillon');

        $q = $request->string('q')->trim()->toString();
        if ($q !== '') {
            $motif = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('numero_dossier', 'like', $motif)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $motif)->orWhere('email', 'like', $motif)));
        }

        if ($request->filled('formation')) {
            $query->where('formation_id', (int) $request->input('formation'));
        }

        $statut = $request->string('statut')->toString();
        if (isset(Candidature::STATUTS[$statut]) && $statut !== 'brouillon') {
            $query->where('statut', $statut);
        }

        return view('admin.candidatures.index', [
            'candidatures' => $query->orderByDesc('soumise_le')->paginate(20)->withQueryString(),
            'formations' => Formation::orderBy('titre')->get(['id', 'titre']),
        ]);
    }

    public function show(Candidature $candidature): View
    {
        abort_if($candidature->statut === 'brouillon', 404);

        // Sessions ouvertes de la formation, avec au moins une place libre (pour inscrire un candidat accepté)
        $sessionsDisponibles = collect();
        if ($candidature->statut === 'acceptee') {
            $estAdmin = auth()->user()->hasRole('admin');
            $sessionsDisponibles = SessionFormation::where('formation_id', $candidature->formation_id)
                ->whereIn('statut', $estAdmin ? ['ouverte', 'complete'] : ['ouverte'])->where('date_fin', '>=', now())
                ->orderBy('date_debut')->get()
                // Un administrateur voit aussi les sessions complètes (inscription hors capacité = décision administrative)
                ->filter(fn ($s) => $estAdmin || $s->placesRestantes() > 0);
        }

        return view('admin.candidatures.show', [
            'candidature' => $candidature->load('user', 'formation', 'documents', 'inscription.session'),
            'pieces' => config('candidature.pieces'),
            'sessionsDisponibles' => $sessionsDisponibles,
            'peutForcer' => auth()->user()->hasRole('admin'),
        ]);
    }

    public function changerStatut(Request $request, Candidature $candidature): RedirectResponse
    {
        abort_if($candidature->statut === 'brouillon', 404);

        $donnees = $request->validate([
            'statut' => ['required', 'string'],
            'message_complement' => ['nullable', 'string', 'max:2000'],
        ]);
        $nouveau = $donnees['statut'];

        if (! in_array($nouveau, $candidature->transitionsPossibles(), true)) {
            return back()->withErrors(['statut' => 'Ce changement de statut n\'est pas autorisé depuis le statut actuel.']);
        }
        if ($nouveau === 'complement' && blank($donnees['message_complement'] ?? null)) {
            return back()->withErrors(['message_complement' => 'Indiquez au candidat ce qui doit être complété.']);
        }

        $ancien = $candidature->statut;

        $modifs = ['statut' => $nouveau];
        if ($nouveau === 'complement') {
            $modifs['message_complement'] = $donnees['message_complement'];
        }

        DB::transaction(fn () => $candidature->update($modifs));

        $candidature->user->notify(new StatutCandidatureChange($candidature->fresh('formation')));
        app(CandidatureMailer::class)->notifier($candidature->fresh(['formation', 'user']), $nouveau);
        LogActivite::enregistrer($request->user(), "candidature.statut:$ancien>$nouveau", $candidature, $request->ip());

        return back()->with('succes', 'Statut mis à jour et candidat notifié.');
    }

    public function observations(Request $request, Candidature $candidature): RedirectResponse
    {
        abort_if($candidature->statut === 'brouillon', 404);

        $donnees = $request->validate(['observations_internes' => ['nullable', 'string', 'max:5000']]);
        $candidature->update($donnees);
        LogActivite::enregistrer($request->user(), 'candidature.observations', $candidature, $request->ip());

        return back()->with('succes', 'Observations enregistrées (non visibles du candidat).');
    }
}
