<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // La durée devient obligatoire en base SEULEMENT si les données existantes le permettent :
        // aucune durée n'est inventée, la migration s'arrête et liste les formations à corriger.
        $invalides = DB::table('formations')
            ->where(fn ($q) => $q->whereNull('duree_heures')->orWhere('duree_heures', '<=', 0))
            ->orderBy('id')->get(['id', 'titre']);

        if ($invalides->isNotEmpty()) {
            $liste = $invalides->map(fn ($f) => "#{$f->id} {$f->titre}")->implode(' ; ');

            throw new RuntimeException(
                "Migration interrompue : {$invalides->count()} formation(s) sans durée valide ({$liste}). "
                ."Renseignez leur durée (en heures) dans l'administration, puis relancez « php artisan migrate »."
            );
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE formations MODIFY duree_heures SMALLINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE formations ADD CONSTRAINT chk_formations_duree_positive CHECK (duree_heures > 0)');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            try {
                DB::statement('ALTER TABLE formations DROP CONSTRAINT chk_formations_duree_positive');
            } catch (Throwable) {
                DB::statement('ALTER TABLE formations DROP CHECK chk_formations_duree_positive');
            }
            DB::statement('ALTER TABLE formations MODIFY duree_heures SMALLINT UNSIGNED NULL');
        }
    }
};
