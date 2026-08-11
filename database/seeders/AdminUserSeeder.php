<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // SuperAdmin : seul rôle avec accès à tous les sites (voir OwnSiteScope).
        // Compte "racine" de la plateforme, à utiliser uniquement pour
        // l'administration globale (créer les sites, les admins de site...).
        User::updateOrCreate(
            ['email' => 'superadmin@acogema.mg'],
            [
                'nom' => 'Super Administrateur',
                'prenom' => 'ACOGEMA',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUPERADMIN,
                'site_id' => null,
                'is_active' => true,
            ]
        );

        // Admin "de site" conservé pour compatibilité : n'a désormais accès
        // qu'aux données de son propre site (celui du premier Site seedé).
        // Pensez à changer ces mots de passe par défaut avant toute mise en
        // production réelle.
        $premierSite = \App\Models\Site::query()->orderBy('id')->first();

        User::updateOrCreate(
            ['email' => 'admin@acogema.mg'],
            [
                'nom' => 'Administrateur',
                'prenom' => 'ACOGEMA',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'site_id' => $premierSite?->id,
                'is_active' => true,
            ]
        );
    }
}
