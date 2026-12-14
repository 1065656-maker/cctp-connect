<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentPublic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocumentPublicController extends Controller
{
    public function index(): View
    {
        return view('admin.documents.index', ['documents' => DocumentPublic::orderByDesc('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'titre' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:500'],
            'fichier' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx', 'max:8192'],
        ], [
            'fichier.mimes' => 'Format refusé : PDF, Word, Excel ou PowerPoint uniquement.',
            'fichier.max' => 'Fichier trop volumineux (8 Mo maximum).',
            'fichier.required' => 'Choisissez un fichier à publier.',
        ]);

        $fichier = $request->file('fichier');
        // Stocké dans l'espace privé sous un nom aléatoire ; le public le télécharge via une route contrôlée (en pièce jointe).
        $chemin = $fichier->storeAs('documents-publics', Str::random(40).'.'.($fichier->guessExtension() ?: 'bin'), 'local');

        DocumentPublic::create([
            'titre' => $request->input('titre'),
            'description' => $request->input('description'),
            'chemin' => $chemin,
            'nom_original' => Str::limit(preg_replace('/[\x00-\x1F\x7F]/', '', $fichier->getClientOriginalName()), 250, ''),
            'mime' => $fichier->getMimeType(),
            'taille_octets' => $fichier->getSize(),
            'actif' => true,
        ]);

        return back()->with('succes', 'Document publié.');
    }

    public function update(Request $request, DocumentPublic $document): RedirectResponse
    {
        $donnees = $request->validate([
            'titre' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $document->update($donnees + ['actif' => $request->boolean('actif')]);

        return back()->with('succes', 'Document mis à jour.');
    }

    public function destroy(DocumentPublic $document): RedirectResponse
    {
        Storage::disk('local')->delete($document->chemin);
        $document->delete();

        return back()->with('succes', 'Document supprimé.');
    }
}
