<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('actualites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auteur_id')->constrained('users')->restrictOnDelete();
            $table->string('titre', 200);
            $table->string('slug', 220)->unique();
            $table->enum('type', ['actualite', 'annonce', 'evenement', 'conference', 'atelier', 'seminaire'])->default('actualite');
            $table->text('contenu');                  // texte brut : jamais de HTML saisi, donc pas de risque XSS
            $table->string('image', 255)->nullable(); // image publique (disque "public")
            $table->dateTime('date_evenement')->nullable();
            $table->enum('statut', ['brouillon', 'publiee', 'archivee'])->default('brouillon');
            $table->dateTime('publiee_le')->nullable();
            $table->timestamps();

            $table->index(['statut', 'publiee_le']);
            $table->index('date_evenement');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actualites');
    }
};
