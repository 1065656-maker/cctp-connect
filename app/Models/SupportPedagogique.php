<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportPedagogique extends Model
{
    protected $table = 'supports_pedagogiques';

    protected $fillable = ['session_id', 'titre', 'nom_original', 'chemin_prive', 'mime', 'taille_octets', 'publie_par'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(SessionFormation::class, 'session_id');
    }
}
