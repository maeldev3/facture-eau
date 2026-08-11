<?php

namespace Database\Seeders;

use App\Models\ConfigTaxe;
use Illuminate\Database\Seeder;

class ConfigTaxeSeeder extends Seeder
{
    public function run(): void
    {
        // Configuration globale par défaut (site_id = null)
        ConfigTaxe::updateOrCreate(['site_id' => null], [
            'taux_renouvellement' => 2,
            'taux_assainissement' => 2,
            'taux_branchement_social' => 2,
            'taux_taxe_communale' => 6,
            'taux_compte_commun' => 2,
            'taux_sur_consommation' => 20,
            'seuil_sur_consommation' => 10,
            'location_compteur' => 2500,
        ]);
    }
}
