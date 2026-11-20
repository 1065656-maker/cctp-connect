<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('session_id')->constrained('sessions_formation')->restrictOnDelete();
            // Pas d'unicité sur candidature_id : une inscription annulée garde son lien, la candidature peut être réinscrite ailleurs.
            $table->foreignId('candidature_id')->nullable()->constrained('candidatures')->nullOnDelete();
            $table->enum('statut', ['confirmee', 'annulee', 'terminee'])->default('confirmee');
            $table->dateTime('inscrit_le');
            $table->timestamps();

            $table->unique(['user_id', 'session_id']); // une seule inscription par personne et par session
            $table->index(['session_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscriptions');
    }
};
