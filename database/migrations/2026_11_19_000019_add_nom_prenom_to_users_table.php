<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('prenom', 100)->nullable()->after('name');
            $table->string('nom', 100)->nullable()->after('prenom');
        });

        // Comptes existants : découpage du nom complet (premier mot = prénom, le reste = nom).
        // Un nom d'un seul mot est rangé dans « nom ». Chaque personne peut corriger depuis son profil.
        foreach (DB::table('users')->select('id', 'name')->get() as $utilisateur) {
            $mots = preg_split('/\s+/', trim((string) $utilisateur->name), 2);
            [$prenom, $nom] = count($mots) === 2 ? [$mots[0], $mots[1]] : [null, $mots[0] ?? null];

            DB::table('users')->where('id', $utilisateur->id)->update(['prenom' => $prenom, 'nom' => $nom]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['prenom', 'nom']);
        });
    }
};
