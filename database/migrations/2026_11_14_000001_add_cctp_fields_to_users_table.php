<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telephone', 30)->nullable()->after('email');
            $table->enum('type_public', ['etudiant', 'professionnel', 'autre'])->nullable()->after('telephone');
            $table->enum('statut', ['actif', 'desactive'])->default('actif')->after('type_public');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['telephone', 'type_public', 'statut']);
        });
    }
};
