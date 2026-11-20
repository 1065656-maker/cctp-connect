<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Actualite extends Model
{
    public const TYPES = [
        'actualite' => 'Actualité',
        'annonce' => 'Annonce',
        'evenement' => 'Événement',
        'conference' => 'Conférence',
        'atelier' => 'Atelier',
        'seminaire' => 'Séminaire',
    ];

    /** Types qui exigent une date. */
    public const TYPES_AVEC_DATE = ['evenement', 'conference', 'atelier', 'seminaire'];

    protected $fillable = ['auteur_id', 'titre', 'slug', 'type', 'contenu', 'image', 'date_evenement', 'statut', 'publiee_le'];

    protected function casts(): array
    {
        return ['date_evenement' => 'datetime', 'publiee_le' => 'datetime'];
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function scopePubliee(Builder $query): Builder
    {
        return $query->where('statut', 'publiee');
    }

    public function libelleType(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function urlImage(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
