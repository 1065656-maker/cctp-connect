<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Parametre extends Model
{
    protected $table = 'parametres';

    protected $fillable = ['cle', 'valeur'];

    /** Seules ces clés sont modifiables (et appliquées à la configuration) : [libellé, type, longueur maximale]. */
    public const CLES = [
        'cctp.presentation' => ['Présentation du Centre', 'textarea', 5000],
        'cctp.contact.adresse' => ['Adresse', 'textarea', 500],
        'cctp.contact.telephone' => ['Téléphone', 'text', 100],
        'cctp.contact.email' => ['Email de contact', 'email', 190],
        'cctp.contact.horaires' => ["Horaires d'ouverture", 'textarea', 500],
        'cctp.a_propos.historique' => ['À propos : historique', 'textarea', 5000],
        'cctp.a_propos.missions' => ['À propos : missions', 'textarea', 5000],
        'cctp.a_propos.vision' => ['À propos : vision', 'textarea', 5000],
        'cctp.a_propos.objectifs' => ['À propos : objectifs', 'textarea', 5000],
        'cctp.a_propos.domaines' => ["À propos : domaines d'intervention", 'textarea', 5000],
        'cctp.a_propos.infrastructures' => ['À propos : infrastructures', 'textarea', 5000],
        'cctp.a_propos.equipe' => ['À propos : équipe et organisation', 'textarea', 5000],
    ];

    public static function charger(): array
    {
        return Cache::rememberForever('parametres.site', fn () => static::pluck('valeur', 'cle')->all());
    }

    /**
     * Applique les valeurs saisies dans l'administration par-dessus config/cctp.php : toutes les pages, emails et
     * attestations qui lisent config('cctp.…') les prennent en compte sans modification. Sans effet si la table n'existe pas encore.
     */
    public static function appliquer(): void
    {
        try {
            foreach (self::charger() as $cle => $valeur) {
                if (isset(self::CLES[$cle])) {
                    config([$cle => filled($valeur) ? $valeur : null]);
                }
            }
        } catch (\Throwable) {
            // base indisponible ou migration non lancée : on garde les valeurs du fichier de configuration
        }
    }

    public static function enregistrer(string $cle, ?string $valeur): void
    {
        static::updateOrCreate(['cle' => $cle], ['valeur' => $valeur]);
        Cache::forget('parametres.site');
    }
}
