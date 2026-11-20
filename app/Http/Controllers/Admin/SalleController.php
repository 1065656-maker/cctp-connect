<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Salle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalleController extends Controller
{
    public function index(): View
    {
        return view('admin.salles.index', ['salles' => Salle::withCount('sessions')->orderBy('nom')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Salle::create($this->valider($request));

        return redirect()->route('admin.salles.index')->with('succes', 'Salle ajoutée.');
    }

    public function edit(Salle $salle): View
    {
        return view('admin.salles.edit', ['salle' => $salle]);
    }

    public function update(Request $request, Salle $salle): RedirectResponse
    {
        $salle->update($this->valider($request, $salle));

        return redirect()->route('admin.salles.index')->with('succes', 'Salle modifiée.');
    }

    private function valider(Request $request, ?Salle $salle = null): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:100', Rule::unique('salles', 'nom')->ignore($salle?->id)],
            'capacite' => ['required', 'integer', 'min:1', 'max:1000'],
            'localisation' => ['nullable', 'string', 'max:150'],
        ]);
    }
}
