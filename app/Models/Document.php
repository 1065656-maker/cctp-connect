<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    protected $fillable = ['candidature_id', 'type', 'nom_original', 'chemin_prive', 'mime', 'taille_octets', 'hash_sha256'];

    public function candidature(): BelongsTo
    {
        return $this->belongsTo(Candidature::class);
    }
}
