<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Partenaire extends Model
{
    protected $fillable = ['nom', 'url', 'logo', 'ordre', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    public function urlLogo(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }
}
