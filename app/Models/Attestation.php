<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attestation extends Model
{
    protected $fillable = [
        'inscription_id', 'numero', 'code_verification', 'nom_apprenant', 'intitule_formation',
        'date_debut', 'date_fin', 'delivree_le', 'delivree_par', 'statut',
    ];

    protected function casts(): array
    {
        return ['date_debut' => 'date', 'date_fin' => 'date', 'delivree_le' => 'date'];
    }

    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    public function estValide(): bool
    {
        return $this->statut === 'valide';
    }

    public function urlVerification(): string
    {
        return route('verification.afficher', $this->code_verification);
    }

    /** Nom masqué pour la page publique (« Awa Diop » devient « A*** D*** ») : on ne divulgue pas le nom complet. */
    public function nomMasque(): string
    {
        return collect(preg_split('/\s+/', trim($this->nom_apprenant)))
            ->filter()
            ->map(fn ($mot) => mb_strtoupper(mb_substr($mot, 0, 1)).'***')
            ->implode(' ');
    }
}
