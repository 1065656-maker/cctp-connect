<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Trois notions distinctes :
        //  - durée totale de la formation  -> formations.duree_heures (ex. 20 h)
        //  - durée d'une séance            -> seances.duree_minutes   (ex. 4 h)
        //  - période de la session         -> sessions_formation.date_debut / date_fin (ex. du 1er au 5 décembre)
        Schema::create('seances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('sessions_formation')->cascadeOnDelete();
            $table->date('date');
            $table->time('heure_debut');
            $table->time('heure_fin');
            $table->unsignedSmallInteger('duree_minutes');
            $table->string('theme', 200)->nullable();
            $table->timestamps();

            $table->index(['session_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seances');
    }
};
