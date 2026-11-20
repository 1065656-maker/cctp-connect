<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidature_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('evenement', 40);               // statut de la candidature à l'origine de l'email
            $table->string('cle_unique', 80)->unique();    // un même événement ne produit jamais deux emails
            $table->string('destinataire', 255);
            $table->string('sujet', 255);
            $table->enum('statut_envoi', ['en_attente', 'envoye', 'echoue'])->default('en_attente');
            $table->unsignedSmallInteger('tentatives')->default(0);
            $table->string('erreur', 500)->nullable();     // message technique tronqué, sans le contenu de l'email
            $table->timestamp('envoye_le')->nullable();
            $table->timestamps();

            $table->index(['statut_envoi', 'created_at']);
            $table->index('candidature_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
    }
};
