<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Candidature extends Model
{
    public const STATUTS = [
        'brouillon' => 'Brouillon',
        'soumise' => 'Soumise',
        'en_examen' => "En cours d'examen",
        'complement' => 'En attente de complément',
        'acceptee' => 'Acceptée',
        'refusee' => 'Refusée',
        'liste_attente' => "Liste d'attente",
        'inscription_confirmee' => 'Inscription confirmée',
    ];

    /** Changements de statut autorisés pour le personnel. Le candidat repasse de "complément" à "soumise" en resoumettant. */
    public const TRANSITIONS = [
        'soumise' => ['en_examen'],
        'en_examen' => ['acceptee', 'refusee', 'liste_attente', 'complement'],
        'complement' => ['refusee'],
        'liste_attente' => ['acceptee', 'refusee'],
        'acceptee' => [], // la seule suite est l'inscription à une session (module inscriptions)
    ];

    protected $fillable = [
        'user_id', 'formation_id', 'session_souhaitee_id', 'statut', 'motivation', 'numero_dossier', 'soumise_le',
        'observations_internes', 'message_complement',
    ];

    protected function casts(): array
    {
        return ['soumise_le' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sessionSouhaitee(): BelongsTo
    {
        return $this->belongsTo(SessionFormation::class, 'session_souhaitee_id');
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /** Inscription active éventuelle (une candidature acceptée est inscrite à une session). */
    public function inscription(): HasOne
    {
        return $this->hasOne(Inscription::class)->where('statut', 'confirmee');
    }

    /** Le candidat ne peut modifier son dossier qu'en brouillon ou quand un complément est demandé. */
    public function estModifiable(): bool
    {
        return in_array($this->statut, ['brouillon', 'complement'], true);
    }

    public function transitionsPossibles(): array
    {
        return self::TRANSITIONS[$this->statut] ?? [];
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }
}
