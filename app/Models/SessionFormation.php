<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SessionFormation extends Model
{
    protected $table = 'sessions_formation';

    public const STATUTS = [
        'planifiee' => 'Programmée',
        'ouverte' => 'Ouverte aux inscriptions',
        'complete' => 'Complète',
        'terminee' => 'Terminée',
        'annulee' => 'Annulée',
    ];

    protected $fillable = ['reference', 'formation_id', 'formateur_id', 'salle_id', 'modalite', 'lieu', 'date_debut', 'date_fin', 'capacite_max', 'statut'];

    protected function casts(): array
    {
        return ['date_debut' => 'datetime', 'date_fin' => 'datetime'];
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function formateur(): BelongsTo
    {
        return $this->belongsTo(Formateur::class);
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class);
    }

    public function seances(): HasMany
    {
        return $this->hasMany(Seance::class, 'session_id');
    }

    /** Heures effectivement réparties en séances (durée de la session, à ne pas confondre avec sa période calendaire). */
    public function minutesProgrammees(): int
    {
        return (int) $this->seances()->sum('duree_minutes');
    }

    public function dureeFormationMinutes(): ?int
    {
        $heures = $this->formation->duree_heures;

        return $heures ? $heures * 60 : null;
    }

    public function libelleModalite(): string
    {
        return Formation::MODALITES[$this->modalite] ?? '';
    }

    /** Sessions montrées au public : ouvertes aux inscriptions ou complètes, pas encore commencées. */
    public function scopeVisiblesAuPublic(Builder $query): Builder
    {
        return $query->whereIn('statut', ['ouverte', 'complete'])->where('date_debut', '>=', now());
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class, 'session_id');
    }

    public function placesPrises(): int
    {
        return $this->inscriptions()->where('statut', 'confirmee')->count();
    }

    public function placesRestantes(): int
    {
        return max(0, $this->capacite_max - $this->placesPrises());
    }

    /** Sessions visibles du public : ouvertes et pas encore commencées. */
    public function scopeOuvertesAVenir(Builder $query): Builder
    {
        return $query->where('statut', 'ouverte')->where('date_debut', '>=', now());
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    /**
     * Détecte les conflits de salle et de formateur : deux sessions non annulées se chevauchent
     * si l'une commence avant la fin de l'autre ET finit après son début (fin = début suivant : pas de conflit).
     * À appeler DANS une transaction (verrou de lecture pour limiter les écritures simultanées).
     *
     * @return array<string,string> erreurs indexées par nom de champ
     */
    public static function verifierConflits(?int $salleId, ?int $formateurId, $debut, $fin, ?int $ignorerId = null): array
    {
        // Dates normalisées : sans cela, la comparaison de textes ('12:00' contre '12:00:00') donne de faux conflits sous SQLite.
        $debut = \Illuminate\Support\Carbon::parse($debut);
        $fin = \Illuminate\Support\Carbon::parse($fin);

        $chevauchantes = fn () => self::query()
            ->where('statut', '!=', 'annulee')
            ->where('date_debut', '<', $fin)
            ->where('date_fin', '>', $debut)
            ->when($ignorerId, fn ($q) => $q->where('id', '!=', $ignorerId))
            ->lockForUpdate();

        $erreurs = [];
        if ($salleId && $chevauchantes()->where('salle_id', $salleId)->exists()) {
            $erreurs['salle_id'] = 'Cette salle est déjà occupée sur ce créneau.';
        }
        if ($formateurId && $chevauchantes()->where('formateur_id', $formateurId)->exists()) {
            $erreurs['formateur_id'] = 'Ce formateur est déjà affecté à une autre session sur ce créneau.';
        }

        return $erreurs;
    }
}
