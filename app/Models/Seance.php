<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Seance extends Model
{
    protected $table = 'seances';

    protected $fillable = ['session_id', 'date', 'heure_debut', 'heure_fin', 'duree_minutes', 'theme'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(SessionFormation::class, 'session_id');
    }

    public function jour(): Carbon
    {
        return Carbon::parse($this->date);
    }

    /** « 09:00 » : toujours stocké avec les secondes pour que les comparaisons de texte restent exactes. */
    public static function normaliser(string $heure): string
    {
        return strlen($heure) === 5 ? $heure.':00' : $heure;
    }

    public static function minutesEntre(string $debut, string $fin): int
    {
        [$h1, $m1] = array_map('intval', explode(':', $debut));
        [$h2, $m2] = array_map('intval', explode(':', $fin));

        return ($h2 * 60 + $m2) - ($h1 * 60 + $m1);
    }

    /** 240 -> « 4 h », 90 -> « 1 h 30 », 45 -> « 45 min ». */
    public static function formaterMinutes(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        if ($m === 0) {
            return $h.' h';
        }

        return $h > 0 ? $h.' h '.str_pad((string) $m, 2, '0', STR_PAD_LEFT) : $m.' min';
    }

    public function plage(): string
    {
        return substr($this->heure_debut, 0, 5).' - '.substr($this->heure_fin, 0, 5);
    }
}
