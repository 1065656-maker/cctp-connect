<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidature_id')->constrained()->cascadeOnDelete();
            $table->string('type', 60);
            $table->string('nom_original', 255);
            $table->string('chemin_prive', 255);   // stockage privé, jamais dans public/
            $table->string('mime', 100);
            $table->unsignedInteger('taille_octets');
            $table->char('hash_sha256', 64);
            $table->timestamps();

            $table->index(['candidature_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
