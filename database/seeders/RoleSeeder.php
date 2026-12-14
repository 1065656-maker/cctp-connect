<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'super_admin' => 'Super administrateur',
            'admin' => 'Administrateur',
            'gestionnaire' => 'Gestionnaire des formations',
            'formateur' => 'Formateur',
            'apprenant' => 'Apprenant',
            'candidat' => 'Candidat',
        ];
        foreach ($roles as $code => $libelle) {
            Role::updateOrCreate(['code' => $code], ['libelle' => $libelle]);
        }

        // Permissions de départ ; à ajuster avec le Centre.
        $permissions = [
            'formations.gerer' => 'Gérer les formations',
            'sessions.gerer' => 'Gérer les sessions',
            'candidatures.voir' => 'Consulter les candidatures',
            'candidatures.decider' => 'Accepter ou refuser les candidatures',
            'utilisateurs.gerer' => 'Gérer les utilisateurs',
            'contenus.gerer' => 'Gérer les contenus publics',
            'supports.publier' => 'Publier des supports pédagogiques',
            'presences.gerer' => 'Gérer les présences',
            'statistiques.voir' => 'Consulter les statistiques',
            'entreprises.gerer' => 'Traiter les demandes des entreprises',
        ];
        foreach ($permissions as $code => $libelle) {
            Permission::updateOrCreate(['code' => $code], ['libelle' => $libelle]);
        }

        $map = [
            'admin' => array_keys($permissions),
            'gestionnaire' => ['formations.gerer', 'sessions.gerer', 'candidatures.voir',
                'candidatures.decider', 'contenus.gerer', 'statistiques.voir', 'entreprises.gerer'],
            'formateur' => ['supports.publier', 'presences.gerer'],
        ];
        foreach ($map as $roleCode => $codes) {
            $ids = Permission::whereIn('code', $codes)->pluck('id');
            Role::where('code', $roleCode)->first()->permissions()->sync($ids);
        }

        // Premier super administrateur : identifiants lus dans .env, jamais écrits dans le code.
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        // Jamais pendant les tests : ils ne doivent pas dépendre du .env de la machine
        if ($email && $password && ! app()->environment('testing')) {
            $admin = User::firstOrCreate(
                ['email' => $email],
                ['name' => env('ADMIN_NAME', 'Super administrateur'), 'password' => Hash::make($password)]
            );
            $admin->roles()->syncWithoutDetaching([Role::where('code', 'super_admin')->value('id')]);
        }
    }
}
