<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('formations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categorie_id')->constrained('categories')->restrictOnDelete();
            $table->string('titre', 200);
            $table->string('slug', 220)->unique();
            $table->string('image', 255)->nullable();
            $table->text('description')->nullable();
            $table->text('objectifs')->nullable();
            $table->text('programme')->nullable();
            $table->text('competences')->nullable();
            $table->enum('public_cible', ['etudiants', 'professionnels', 'tous'])->default('tous');
            $table->text('prerequis')->nullable();
            $table->unsignedSmallInteger('duree_heures')->nullable();
            $table->enum('modalite', ['presentiel', 'distance', 'hybride'])->nullable();
            $table->decimal('cout', 10, 2)->nullable(); // NULL = non confirmé, donc non affiché
            $table->enum('statut', ['brouillon', 'publiee', 'archivee'])->default('brouillon');
            $table->timestamps();

            $table->index('statut');
            $table->index('categorie_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formations');
    }
};
