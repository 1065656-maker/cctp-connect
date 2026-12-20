<?php

namespace Database\Seeders;

use App\Models\Categorie;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorieSeeder extends Seeder
{
    /** Domaines de formation du CCTP (liste validée par le Centre). */
    public const NOMS = [
        'Informatique et numérique',
        'Bureautique et outils professionnels',
        'Cybersécurité',
        'Intelligence artificielle',
        'Réseaux et télécommunications',
        'Cloud computing',
        'Développement web et mobile',
        'Marketing digital',
        'Entrepreneuriat',
        'Comptabilité et gestion',
        'Management et leadership',
        'Communication professionnelle',
        'Ressources humaines',
        'Analyse de données',
        'Infographie et design numérique',
        'Maintenance informatique',
        'Gestion de projets',
        'Commerce et vente',
    ];

    /**
     * Catégories renommées (ancien slug => nouveau nom) : la catégorie existante est
     * renommée sur place, ses formations restent donc rattachées.
     */
    private const RENOMMEES = [
        'bureautique' => 'Bureautique et outils professionnels',
        'management' => 'Management et leadership',
    ];

    /** Anciennes catégories proposées au départ, remplacées par la liste ci-dessus. */
    private const ANCIENNES = [
        'gestion-et-management', 'comptabilite-et-finance', 'developpement-personnel', 'autres-formations-professionnelles',
    ];

    public function run(): void
    {
        foreach (self::RENOMMEES as $ancienSlug => $nom) {
            $ancienne = Categorie::where('slug', $ancienSlug)->first();
            if ($ancienne && ! Categorie::where('slug', Str::slug($nom))->exists()) {
                $ancienne->update(['nom' => $nom, 'slug' => Str::slug($nom)]);
            }
        }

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
