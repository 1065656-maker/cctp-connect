<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sessions_formation', function (Blueprint $table) {
            $table->string('reference', 40)->nullable()->after('id');
            $table->enum('modalite', ['presentiel', 'distance', 'hybride'])->default('presentiel')->after('salle_id');
            $table->string('lieu', 255)->nullable()->after('modalite'); // lieu précis, lien de visioconférence ou plateforme
        });

        // Sessions existantes : on reprend la modalité de leur formation quand elle est connue.
        foreach (DB::table('formations')->whereNotNull('modalite')->get(['id', 'modalite']) as $formation) {
            DB::table('sessions_formation')->where('formation_id', $formation->id)->update(['modalite' => $formation->modalite]);
        }
    }

    public function down(): void
    {
        Schema::table('sessions_formation', function (Blueprint $table) {
            $table->dropColumn(['reference', 'modalite', 'lieu']);
        });
    }
};
