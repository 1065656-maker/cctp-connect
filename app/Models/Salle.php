<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salle extends Model
{
    protected $fillable = ['nom', 'capacite', 'localisation'];

    public function sessions(): HasMany
    {
        return $this->hasMany(SessionFormation::class, 'salle_id');
    }
}
