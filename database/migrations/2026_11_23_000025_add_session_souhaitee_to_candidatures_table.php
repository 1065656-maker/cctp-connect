<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('candidatures', function (Blueprint $table) {
            $table->unsignedBigInteger('session_souhaitee_id')->nullable()->after('formation_id');
        });

        // Contrainte d'intégrité sur MySQL / MariaDB (SQLite, utilisé pour les tests, ne permet pas de l'ajouter après coup).
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::table('candidatures', function (Blueprint $table) {
                $table->foreign('session_souhaitee_id')->references('id')->on('sessions_formation')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::table('candidatures', function (Blueprint $table) {
                $table->dropForeign(['session_souhaitee_id']);
            });
        }
        Schema::table('candidatures', function (Blueprint $table) {
            $table->dropColumn('session_souhaitee_id');
        });
    }
};
