<?php

namespace Database\Seeders;

use App\Models\Categorie;
use App\Models\Formation;
use Illuminate\Database\Seeder;

/**
 * DONNÉES DE TEST UNIQUEMENT. Ce ne sont PAS des formations du CCTP.
 * À supprimer avant la mise en production (le préfixe [TEST] les identifie).
 */
class FormationTestSeeder extends Seeder
{
    public function run(): void
    {
        $info = Categorie::where('slug', 'informatique-et-numerique')->value('id');
        $gestion = Categorie::where('slug', 'management')->value('id');

        $lignes = [
            ['[TEST] Formation exemple A', 'test-formation-a', $info, 'tous', 15, 'publiee'],
            ['[TEST] Formation exemple B', 'test-formation-b', $info, 'professionnels', 40, 'publiee'],
            ['[TEST] Formation exemple C', 'test-formation-c', $gestion, 'etudiants', 80, 'publiee'],
            ['[TEST] Formation en brouillon', 'test-formation-brouillon', $gestion, 'tous', 30, 'brouillon'],
        ];

        foreach ($lignes as [$titre, $slug, $cat, $public, $duree, $statut]) {
            Formation::updateOrCreate(['slug' => $slug], [
                'categorie_id' => $cat,
                'titre' => $titre,
                'description' => 'Texte provisoire de test, sans valeur officielle.',
                'objectifs' => "Objectif provisoire 1\nObjectif provisoire 2",
                'programme' => "Module 1 (provisoire)\nModule 2 (provisoire)",
                'public_cible' => $public,
                'duree_heures' => $duree,
                'statut' => $statut,
            ]);
        }
    }
}
