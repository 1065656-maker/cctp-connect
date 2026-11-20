<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogActivite extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'logs_activites';

    protected $fillable = ['user_id', 'action', 'objet_type', 'objet_id', 'adresse_ip'];

    /** Journalise une action sensible (qui, quoi, sur quel objet, depuis quelle IP). */
    public static function enregistrer(?User $user, string $action, ?Model $objet = null, ?string $ip = null): self
    {
        return self::create([
            'user_id' => $user?->id,
            'action' => $action,
            'objet_type' => $objet ? class_basename($objet) : null,
            'objet_id' => $objet?->getKey(),
            'adresse_ip' => $ip,
        ]);
    }
}
