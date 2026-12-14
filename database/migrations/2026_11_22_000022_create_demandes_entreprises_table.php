<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('demandes_entreprises', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->nullable()->unique();   // DE-2026-00001, attribuée après création
            $table->enum('type_demande', ['formation_sur_mesure', 'devis', 'accompagnement'])->default('formation_sur_mesure');
            $table->string('entreprise', 150);
            $table->string('secteur', 150);
            $table->string('responsable', 150);
            $table->string('email', 190);
            $table->string('telephone', 30);
            $table->string('domaine', 150);
            $table->unsignedSmallInteger('nombre_participants');
            $table->text('objectifs');
            $table->enum('modalite', ['presentiel', 'distance', 'hybride', 'a_definir'])->default('a_definir');
            $table->text('message')->nullable();
            $table->timestamp('consentement_le');                    // accord pour le traitement des données de la demande
            $table->enum('statut', ['nouvelle', 'en_cours', 'traitee'])->default('nouvelle');
            $table->text('notes_internes')->nullable();              // jamais visibles du demandeur
            $table->timestamps();

            $table->index(['statut', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes_entreprises');
    }
};
