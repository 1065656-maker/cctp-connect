<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogActivite;
use App\Models\Parametre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContenuController extends Controller
{
    /** Nom du champ de formulaire : un point dans un nom de champ serait transformé par PHP, on le remplace. */
    private function champ(string $cle): string
    {
        return str_replace('.', '__', $cle);
    }

    public function edit(): View
    {
        $champs = [];
        foreach (Parametre::CLES as $cle => [$libelle, $type, $max]) {
            $champs[] = ['nom' => $this->champ($cle), 'libelle' => $libelle, 'type' => $type, 'max' => $max, 'valeur' => config($cle)];
        }

        return view('admin.contenus.edit', ['champs' => $champs]);
    }

    public function update(Request $request): RedirectResponse
    {
        $regles = [];
        foreach (Parametre::CLES as $cle => [$libelle, $type, $max]) {
            $regles[$this->champ($cle)] = ['nullable', 'string', 'max:'.$max, ...($type === 'email' ? ['email'] : [])];
        }
        $donnees = $request->validate($regles);

        // Un champ vidé est enregistré comme vide : le site affiche alors « à confirmer par le CCTP ».
        foreach (Parametre::CLES as $cle => $meta) {
            Parametre::enregistrer($cle, $donnees[$this->champ($cle)] ?? null);
        }
        Parametre::appliquer();
        LogActivite::enregistrer($request->user(), 'contenu.informations_modifiees', null, $request->ip());

        return back()->with('succes', 'Informations enregistrées : elles sont visibles immédiatement sur le site.');
    }
}
