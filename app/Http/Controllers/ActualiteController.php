<?php

namespace App\Http\Controllers;

use App\Models\Actualite;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActualiteController extends Controller
{
    public function index(Request $request): View
    {
        $query = Actualite::publiee()->orderByDesc('publiee_le');

        $type = $request->string('type')->toString();
        if (isset(Actualite::TYPES[$type])) {
            $query->where('type', $type);
        }

        return view('actualites.index', ['actualites' => $query->paginate(9)->withQueryString()]);
    }

    public function show(string $slug): View
    {
        return view('actualites.show', ['actualite' => Actualite::publiee()->where('slug', $slug)->firstOrFail()]);
    }
}
