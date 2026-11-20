<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attestation;
use App\Models\Inscription;
use App\Models\LogActivite;
use App\Models\SessionFormation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttestationController extends Controller
{
    public function delivrer(Request $request, Inscription $inscription): RedirectResponse
    {
        $erreur = $this->emettre($inscription->load('user', 'session.formation'), $request->user(), $request->ip());

        return $erreur
            ? back()->withErrors(['attestation' => $erreur])
            : back()->with('succes', 'Attestation délivrée.');
    }

    public function delivrerTous(Request $request, SessionFormation $session): RedirectResponse
    {
        $delivrees = 0;
        foreach (Inscription::with('user', 'session.formation')->where('session_id', $session->id)->where('statut', 'confirmee')->get() as $inscription) {
            if ($this->emettre($inscription, $request->user(), $request->ip()) === null) {
                $delivrees++;
            }
        }

        return back()->with('succes', "$delivrees attestation(s) délivrée(s).");
    }

    public function revoquer(Request $request, Attestation $attestation): RedirectResponse
    {
        $attestation->update(['statut' => 'revoquee']);
        LogActivite::enregistrer($request->user(), 'attestation.revoquee', $attestation, $request->ip());

        return back()->with('succes', 'Attestation révoquée : la vérification publique l\'indiquera.');
    }

    /** @return string|null message d'erreur, ou null si l'attestation a été délivrée */
    private function emettre(Inscription $inscription, User $par, ?string $ip): ?string
    {
        if (! in_array($inscription->statut, ['confirmee', 'terminee'], true)) {
            return 'Seule une inscription confirmée peut recevoir une attestation.';
        }
        if ($inscription->session->statut !== 'terminee') {
            return 'La session doit être marquée « Terminée » avant de délivrer des attestations.';
        }
        if (Attestation::where('inscription_id', $inscription->id)->exists()) {
            return 'Une attestation existe déjà pour cette inscription.';
        }

        $attestation = DB::transaction(function () use ($inscription, $par) {
            $attestation = Attestation::create([
                'inscription_id' => $inscription->id,
                'code_verification' => bin2hex(random_bytes(16)),
                'nom_apprenant' => $inscription->user->name,
                'intitule_formation' => $inscription->session->formation->titre,
                'date_debut' => $inscription->session->date_debut->toDateString(),
                'date_fin' => $inscription->session->date_fin->toDateString(),
                'delivree_le' => now()->toDateString(),
                'delivree_par' => $par->id,
            ]);
            $attestation->update(['numero' => sprintf('ATT-%s-%05d', now()->format('Y'), $attestation->id)]);

            return $attestation;
        });

        LogActivite::enregistrer($par, 'attestation.delivree', $attestation, $ip);

        return null;
    }
}
