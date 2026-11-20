<?php

namespace App\Http\Controllers;

use App\Models\Candidature;
use App\Models\Document;
use App\Models\Formation;
use App\Services\CandidatureMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CandidatureController extends Controller
{
    public function index(Request $request): View
    {
        return view('candidatures.index', [
            'candidatures' => Candidature::with('formation')
                ->where('user_id', $request->user()->id)->latest()->get(),
        ]);
    }

    /** Démarre (ou reprend) une candidature pour une formation publiée. */
    public function creer(Request $request, string $slug): RedirectResponse
    {
        $formation = Formation::publiee()->where('slug', $slug)->firstOrFail();

        $candidature = Candidature::where('user_id', $request->user()->id)
            ->where('formation_id', $formation->id)
            ->where('statut', '!=', 'refusee')
            ->first()
            ?? Candidature::create([
                'user_id' => $request->user()->id,
                'formation_id' => $formation->id,
                'statut' => 'brouillon',
            ]);

        return redirect()->route('candidatures.show', $candidature);
    }

    public function show(Candidature $candidature): View
    {
        Gate::authorize('view', $candidature);

        return view('candidatures.show', [
            'candidature' => $candidature->load('formation', 'documents'),
            'pieces' => config('candidature.pieces'),
        ]);
    }

    public function update(Request $request, Candidature $candidature): RedirectResponse
    {
        Gate::authorize('modifier', $candidature);

        $donnees = $request->validate([
            'motivation' => ['nullable', 'string', 'max:5000'],
            'type_public' => ['nullable', 'in:etudiant,professionnel,autre'],
        ]);
        $candidature->update(['motivation' => $donnees['motivation'] ?? null]);

        // Le profil du candidat alimente la statistique « étudiants / professionnels ».
        if (! empty($donnees['type_public'])) {
            $request->user()->update(['type_public' => $donnees['type_public']]);
        }

        return back()->with('succes', 'Brouillon enregistré.');
    }

    public function televerser(Request $request, Candidature $candidature): RedirectResponse
    {
        Gate::authorize('modifier', $candidature);

        $request->validate([
            'type' => ['required', Rule::in(array_keys(config('candidature.pieces')))],
            'fichier' => [
                'required', 'file',
                'mimes:'.implode(',', config('candidature.extensions')),
                'max:'.config('candidature.taille_max_ko'),
            ],
        ], [
            'fichier.mimes' => 'Format refusé : envoyez un PDF, JPG ou PNG.',
            'fichier.max' => 'Fichier trop volumineux : la limite est de '.round(config('candidature.taille_max_ko') / 1024).' Mo par fichier.',
            'fichier.uploaded' => 'Le fichier n\'a pas pu être envoyé. Vérifiez qu\'il ne dépasse pas '.round(config('candidature.taille_max_ko') / 1024).' Mo, puis réessayez.',
            'fichier.required' => 'Choisissez un fichier à envoyer.',
        ]);

        $fichier = $request->file('fichier');
        $extension = $fichier->guessExtension() ?: 'bin';
        $nom = Str::random(40).'.'.$extension; // nom aléatoire : le nom d'origine n'est jamais utilisé sur le disque

        // Un seul document par type : l'ancien est remplacé.
        foreach ($candidature->documents()->where('type', $request->input('type'))->get() as $ancien) {
            Storage::disk('local')->delete($ancien->chemin_prive);
            $ancien->delete();
        }

        $chemin = Storage::disk('local')->putFileAs('candidatures/'.$candidature->id, $fichier, $nom);

        $candidature->documents()->create([
            'type' => $request->input('type'),
            'nom_original' => Str::limit(preg_replace('/[\x00-\x1F\x7F]/', '', $fichier->getClientOriginalName()), 250, ''),
            'chemin_prive' => $chemin,
            'mime' => $fichier->getMimeType(),
            'taille_octets' => $fichier->getSize(),
            'hash_sha256' => hash_file('sha256', $fichier->getRealPath()),
        ]);

        return back()->with('succes', 'Document ajouté.');
    }

    public function telecharger(Candidature $candidature, Document $document): StreamedResponse
    {
        Gate::authorize('view', $candidature);
        abort_unless($document->candidature_id === $candidature->id, 404);

        return Storage::disk('local')->download($document->chemin_prive, $document->nom_original);
    }

    public function supprimer(Candidature $candidature, Document $document): RedirectResponse
    {
        Gate::authorize('modifier', $candidature);
        abort_unless($document->candidature_id === $candidature->id, 404);

        Storage::disk('local')->delete($document->chemin_prive);
        $document->delete();

        return back()->with('succes', 'Document supprimé.');
    }

    public function soumettre(Candidature $candidature): RedirectResponse
    {
        Gate::authorize('modifier', $candidature);

        $erreurs = [];
        if (blank($candidature->motivation)) {
            $erreurs['motivation'] = 'Rédigez votre lettre de motivation avant de soumettre.';
        }

        $fournis = $candidature->documents()->pluck('type')->all();
        $manquantes = collect(config('candidature.pieces'))
            ->filter(fn ($p, $type) => $p['obligatoire'] && ! in_array($type, $fournis, true))
            ->pluck('libelle');
        if ($manquantes->isNotEmpty()) {
            $erreurs['documents'] = 'Pièces obligatoires manquantes : '.$manquantes->implode(', ').'.';
        }

        if ($erreurs) {
            return back()->withErrors($erreurs);
        }

        DB::transaction(function () use ($candidature) {
            $candidature->update([
                'statut' => 'soumise',
                'soumise_le' => now(),
                'numero_dossier' => $candidature->numero_dossier
                    ?? sprintf('CCTP-%s-%05d', now()->format('Y'), $candidature->id),
            ]);
        });

        app(CandidatureMailer::class)->notifier($candidature->fresh(['formation', 'user']), 'soumise');

        return back()->with('succes', 'Candidature soumise. Votre numéro de dossier : '.$candidature->numero_dossier);
    }
}
