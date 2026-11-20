<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    use MassPrunable;

    protected $fillable = [
        'candidature_id', 'user_id', 'evenement', 'cle_unique', 'destinataire', 'sujet',
        'statut_envoi', 'tentatives', 'erreur', 'envoye_le',
    ];

    protected function casts(): array
    {
        return ['envoye_le' => 'datetime'];
    }

    public function candidature(): BelongsTo
    {
        return $this->belongsTo(Candidature::class);
    }

    /** Conservation limitée : les entrées de plus de 12 mois sont purgées par `php artisan model:prune`. */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subMonths(12));
    }
}
