<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemandeEntreprise extends Model
{
    protected $table = 'demandes_entreprises';

    public const TYPES = [
        'formation_sur_mesure' => 'Formation personnalisée',
        'devis' => 'Demande de devis',
        'accompagnement' => 'Demande d\'accompagnement',
    ];

    public const MODALITES = [
        'presentiel' => 'Présentiel',
        'distance' => 'À distance',
        'hybride' => 'Hybride',
        'a_definir' => 'À définir avec le Centre',
    ];

    public const STATUTS = ['nouvelle' => 'Nouvelle', 'en_cours' => 'En cours de traitement', 'traitee' => 'Traitée'];

    protected $fillable = [
        'reference', 'type_demande', 'entreprise', 'secteur', 'responsable', 'email', 'telephone', 'domaine',
        'nombre_participants', 'objectifs', 'modalite', 'message', 'consentement_le', 'statut', 'notes_internes',
    ];

    protected function casts(): array
    {
        return ['consentement_le' => 'datetime'];
    }
}
