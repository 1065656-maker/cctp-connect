<?php

namespace App\Http\Controllers;

use App\Models\DocumentPublic;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(): View
    {
        return view('documents.index', ['documents' => DocumentPublic::where('actif', true)->orderBy('titre')->get()]);
    }

    public function telecharger(DocumentPublic $document): StreamedResponse
    {
        abort_unless($document->actif, 404);

        return Storage::disk('local')->download($document->chemin, $document->nom_original);
    }
}
