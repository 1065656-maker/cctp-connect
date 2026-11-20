<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('candidatures', function (Blueprint $table) {
            $table->id();
            $table->string('numero_dossier', 30)->nullable()->unique(); // attribué à la soumission
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('formation_id')->constrained()->restrictOnDelete();
            $table->enum('statut', [
                'brouillon', 'soumise', 'en_examen', 'complement', 'acceptee',
                'refusee', 'liste_attente', 'inscription_confirmee',
            ])->default('brouillon');
            $table->text('motivation')->nullable();
            $table->text('observations_internes')->nullable(); // jamais visible du candidat
            $table->timestamp('soumise_le')->nullable();
            $table->timestamps();

            $table->index('statut');
            $table->index(['formation_id', 'statut']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidatures');
    }
};
