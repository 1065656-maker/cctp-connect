<?php

namespace App\Models;

use App\Models\Concerns\HasRoles;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'prenom', 'nom', 'email', 'password', 'telephone', 'type_public', 'statut', 'remember_token'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    protected static function booted(): void
    {
        // « name » reste le nom complet affiché partout (listes, attestations, notifications) :
        // il est recomposé à partir du prénom et du nom chaque fois que l'un des deux est renseigné.
        static::saving(function (User $utilisateur) {
            if (filled($utilisateur->prenom) || filled($utilisateur->nom)) {
                $utilisateur->name = trim(trim((string) $utilisateur->prenom).' '.trim((string) $utilisateur->nom));
            }
        });
    }

    /** Nom complet « Prénom Nom ». */
    public function nomComplet(): string
    {
        return $this->name;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
