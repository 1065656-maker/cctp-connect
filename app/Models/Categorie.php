<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categorie extends Model
{
    protected $table = 'categories';

    public $timestamps = false;

    protected $fillable = ['nom', 'slug'];

    public function formations(): HasMany
    {
        return $this->hasMany(Formation::class, 'categorie_id');
    }
}
