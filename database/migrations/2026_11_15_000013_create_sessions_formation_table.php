<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Nommée sessions_formation : Laravel utilise déjà "sessions" pour les sessions HTTP.
        Schema::create('sessions_formation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formation_id')->constrained()->restrictOnDelete();
            $table->foreignId('formateur_id')->nullable()->constrained('formateurs')->restrictOnDelete();
            $table->foreignId('salle_id')->nullable()->constrained('salles')->restrictOnDelete();
            $table->dateTime('date_debut');
            $table->dateTime('date_fin');
            $table->unsignedSmallInteger('capacite_max');
            $table->enum('statut', ['planifiee', 'ouverte', 'complete', 'terminee', 'annulee'])->default('planifiee');
            $table->timestamps();

            $table->index(['date_debut', 'date_fin']);
            $table->index(['salle_id', 'date_debut', 'date_fin']);
            $table->index(['formateur_id', 'date_debut', 'date_fin']);
            $table->index(['formation_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions_formation');
    }
};
