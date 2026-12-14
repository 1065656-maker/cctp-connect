<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentPublic extends Model
{
    protected $table = 'documents_publics';

    protected $fillable = ['titre', 'description', 'chemin', 'nom_original', 'mime', 'taille_octets', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    public function tailleLisible(): string
    {
        return $this->taille_octets >= 1048576
            ? number_format($this->taille_octets / 1048576, 1, ',', ' ').' Mo'
            : max(1, (int) round($this->taille_octets / 1024)).' Ko';
    }

    public function extension(): string
    {
        return strtoupper(pathinfo($this->nom_original, PATHINFO_EXTENSION));
    }
}
