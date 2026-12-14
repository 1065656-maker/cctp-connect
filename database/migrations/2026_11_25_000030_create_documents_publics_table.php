<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Documents à télécharger par tous (brochures, règlement…). Distincts des pièces justificatives (table « documents »).
        Schema::create('documents_publics', function (Blueprint $table) {
            $table->id();
            $table->string('titre', 200);
            $table->string('description', 500)->nullable();
            $table->string('chemin', 255);                // disque privé : le téléchargement passe par le contrôleur
            $table->string('nom_original', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('taille_octets');
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->index('actif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents_publics');
    }
};
