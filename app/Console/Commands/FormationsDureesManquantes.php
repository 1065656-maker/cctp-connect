<?php

namespace App\Console\Commands;

use App\Models\Formation;
use Illuminate\Console\Command;

class FormationsDureesManquantes extends Command
{
    protected $signature = 'formations:durees-manquantes';

    protected $description = 'Liste les formations sans durée valide (en heures) : à corriger avant de rendre la durée obligatoire en base';

    public function handle(): int
    {
        $formations = Formation::where(fn ($q) => $q->whereNull('duree_heures')->orWhere('duree_heures', '<', 1))
            ->orderBy('id')->get(['id', 'titre', 'statut']);

        if ($formations->isEmpty()) {
            $this->info('Toutes les formations ont une durée valide.');

            return self::SUCCESS;
        }

        $this->warn($formations->count().' formation(s) sans durée valide :');
        $this->table(['ID', 'Titre', 'Statut'], $formations->map(fn ($f) => [$f->id, $f->titre, $f->statut])->all());
        $this->line("Renseignez leur durée dans l'administration (Formations > Modifier), puis relancez la migration.");

        return self::FAILURE;
    }
}
