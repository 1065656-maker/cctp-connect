<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('attestations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id')->unique()->constrained()->restrictOnDelete(); // une attestation par inscription
            $table->string('numero', 30)->nullable()->unique();   // ATT-2026-00001, attribué après création
            $table->char('code_verification', 32)->unique();       // aléatoire (128 bits), encodé dans le QR code
            // Copie figée des informations au moment de la délivrance : l'attestation ne change pas si le profil change.
            $table->string('nom_apprenant', 200);
            $table->string('intitule_formation', 200);
            $table->date('date_debut');
            $table->date('date_fin');
            $table->date('delivree_le');
            $table->foreignId('delivree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('statut', ['valide', 'revoquee'])->default('valide');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attestations');
    }
};
