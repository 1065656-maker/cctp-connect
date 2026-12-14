<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Formation extends Model
{
    public const NIVEAUX = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'avance' => 'Avancé'];

    public const MODALITES = ['presentiel' => 'Présentiel', 'distance' => 'Distanciel', 'hybride' => 'Hybride'];

    public const PUBLICS = ['etudiants' => 'Étudiants', 'professionnels' => 'Professionnels', 'tous' => 'Tous publics'];

    protected $fillable = [
        'categorie_id', 'titre', 'slug', 'image', 'description', 'objectifs', 'programme',
        'competences', 'public_cible', 'prerequis', 'niveau', 'duree_heures', 'modalite', 'cout', 'statut', 'mise_en_avant',
    ];

    protected function casts(): array
    {
        return ['cout' => 'decimal:2', 'mise_en_avant' => 'boolean'];
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'categorie_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(SessionFormation::class);
    }

    /** Prochaine session ouverte aux inscriptions (la plus proche dans le temps). */
    public function urlImage(): ?string
    {
        return $this->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->image) : null;
    }

    public function prochaineSession(): HasOne
    {
        return $this->hasOne(SessionFormation::class)->ofMany(
            ['date_debut' => 'min', 'id' => 'min'],
            fn ($q) => $q->where('statut', 'ouverte')->where('date_debut', '>=', now()),
        );
    }

    /** Seules les formations publiées sont visibles du public. */
    public function scopePubliee(Builder $query): Builder
    {
        return $query->where('statut', 'publiee');
    }
}
