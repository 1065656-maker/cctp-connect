<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('formations', function (Blueprint $table) {
            $table->enum('niveau', ['debutant', 'intermediaire', 'avance'])->nullable()->after('prerequis');
            $table->boolean('mise_en_avant')->default(false)->after('statut'); // formation « à la une », choisie par le Centre
            $table->index('mise_en_avant');
            $table->index('niveau');
        });
    }

    public function down(): void
    {
        Schema::table('formations', function (Blueprint $table) {
            $table->dropIndex(['mise_en_avant']);
            $table->dropIndex(['niveau']);
            $table->dropColumn(['niveau', 'mise_en_avant']);
        });
    }
};
