<?php

namespace Database\Seeders;

use App\Models\Categorie;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorieSeeder extends Seeder
{
    /** Domaines de formation du CCTP (liste à faire valider par le Centre). */
    public const NOMS = [
        'Informatique et numérique',
        'Bureautique',
        'Cybersécurité',
        'Intelligence artificielle',
        'Réseaux et télécommunications',
        'Cloud computing',
        'Marketing digital',
        'Entrepreneuriat',
        'Comptabilité et gestion',
        'Management',
        'Communication professionnelle',
        'Ressources humaines',
    ];

    /** Anciennes catégories proposées au départ, remplacées par la liste ci-dessus. */
    private const ANCIENNES = [
        'gestion-et-management', 'comptabilite-et-finance', 'developpement-personnel', 'autres-formations-professionnelles',
    ];

    public function run(): void
    {
        foreach (self::NOMS as $nom) {
            Categorie::updateOrCreate(['slug' => Str::slug($nom)], ['nom' => $nom]);
        }

        // Une ancienne catégorie n'est supprimée que si AUCUNE formation n'y est rattachée : on ne casse jamais de données.
        foreach (self::ANCIENNES as $slug) {
            $categorie = Categorie::where('slug', $slug)->first();
            if ($categorie && ! $categorie->formations()->exists()) {
                $categorie->delete();
            }
        }
    }
}
