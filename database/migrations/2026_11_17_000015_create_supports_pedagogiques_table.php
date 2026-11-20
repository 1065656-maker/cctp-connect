<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('supports_pedagogiques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('sessions_formation')->cascadeOnDelete();
            $table->string('titre', 200);
            $table->string('nom_original', 255);
            $table->string('chemin_prive', 255); // stockage privé, jamais dans public/
            $table->string('mime', 100);
            $table->unsignedInteger('taille_octets');
            $table->foreignId('publie_par')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supports_pedagogiques');
    }
};
