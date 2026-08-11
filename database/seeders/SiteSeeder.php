<?php

namespace Database\Seeders;

use App\Models\Site;
use Illuminate\Database\Seeder;

class SiteSeeder extends Seeder
{
    public function run(): void
    {
        $sites = [
            ['nom' => 'BEFORONA', 'agence' => 'Agence BEFORONA', 'email' => 'rehasajp@yahoo.com', 'siege' => '034 38 98 001', 'tarif_bp' => 1400, 'tarif_bs' => 1000],
            ['nom' => 'AMBOHITSIMANOVA', 'agence' => 'Agence AMBOHITSIMANOVA', 'email' => 'rehasajp@yahoo.com', 'siege' => '034 38 98 001', 'tarif_bp' => 1500, 'tarif_bs' => 1200],
            ['nom' => 'AMBOHIMANAMBOLA', 'agence' => 'Agence AMBOHIMANAMBOLA', 'email' => 'rehasajp@yahoo.com', 'siege' => '034 38 98 001', 'tarif_bp' => 1700, 'tarif_bs' => 1500],
            ['nom' => 'AMBATOMARINA', 'agence' => 'Agence AMBATOMARINA', 'email' => 'rehasajp@yahoo.com', 'siege' => '034 38 98 001', 'tarif_bp' => 1500, 'tarif_bs' => 1200],
        ];

        foreach ($sites as $site) {
            Site::updateOrCreate(['nom' => $site['nom']], $site);
        }
    }
}
