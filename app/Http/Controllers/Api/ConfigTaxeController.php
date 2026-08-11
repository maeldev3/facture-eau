<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfigTaxe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * ConfigTaxe n'utilise volontairement PAS le scope global BelongsToOwnSite
 * (voir ConfigTaxe::pour(), qui a besoin de lire aussi bien la config d'un
 * site précis que la config globale site_id=null pour son mécanisme de repli,
 * et qui est appelée en interne par FactureService sans lien avec une requête
 * HTTP). Le filtrage par site est donc fait explicitement ici, au niveau des
 * actions exposées en HTTP.
 */
class ConfigTaxeController extends Controller
{
    /**
     * GET /api/config-taxes
     * SuperAdmin : toutes les configs (mise en cache, table quasi statique).
     * Autre rôle : uniquement la config globale + celle de SON site (jamais
     * celle des autres sites) — non mise en cache car dépend de l'utilisateur.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return Cache::remember('config_taxes:all', 3600, function () {
                return ConfigTaxe::with('site')->get();
            });
        }

        return ConfigTaxe::with('site')
            ->where(function ($q) use ($user) {
                $q->whereNull('site_id')->orWhere('site_id', $user->site_id);
            })
            ->get();
    }

    /**
     * GET /api/config-taxes/actuelle?site_id=
     * Un non-SuperAdmin ne peut jamais interroger la config d'un autre site :
     * le site_id envoyé est ignoré et remplacé par le sien.
     */
    public function actuelle(Request $request)
    {
        $user = $request->user();
        $siteId = $user->isSuperAdmin() ? $request->site_id : $user->site_id;

        return ConfigTaxe::pour($siteId);
    }

    /**
     * POST /api/config-taxes (admin de site ou superadmin, cf. routes/api.php)
     * Un admin de site ne peut créer/mettre à jour QUE la config de son propre
     * site : il ne peut ni cibler un autre site, ni écraser la config globale
     * (site_id = null), qui impacterait tous les sites.
     */
    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = $request->user();

        if (! $user->isSuperAdmin()) {
            $data['site_id'] = $user->site_id;
        }

        $config = ConfigTaxe::updateOrCreate(['site_id' => $data['site_id'] ?? null], $data);

        $this->flushCaches($data['site_id'] ?? null);

        return $config;
    }

    /** PUT /api/config-taxes/{configTaxe} (admin de site ou superadmin) */
    public function update(Request $request, ConfigTaxe $configTaxe)
    {
        $user = $request->user();

        // Un admin de site ne peut modifier que la config de son propre site,
        // jamais celle d'un autre site ni la config globale.
        if (! $user->isSuperAdmin() && (int) $configTaxe->site_id !== (int) $user->site_id) {
            return response()->json(['message' => 'Accès refusé : privilèges insuffisants.'], 403);
        }

        $data = $this->validated($request);

        if (! $user->isSuperAdmin()) {
            $data['site_id'] = $user->site_id;
        }

        $configTaxe->update($data);

        $this->flushCaches($configTaxe->site_id);

        return $configTaxe;
    }

    /** Invalide le cache de config après toute écriture. */
    protected function flushCaches(?int $siteId): void
    {
        ConfigTaxe::oublierCache($siteId);
        Cache::forget('config_taxes:all');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'site_id' => ['nullable', 'exists:sites,id'],
            'taux_renouvellement' => ['required', 'numeric', 'min:0', 'max:100'],
            'taux_assainissement' => ['required', 'numeric', 'min:0', 'max:100'],
            'taux_branchement_social' => ['required', 'numeric', 'min:0', 'max:100'],
            'taux_taxe_communale' => ['required', 'numeric', 'min:0', 'max:100'],
            'taux_compte_commun' => ['required', 'numeric', 'min:0', 'max:100'],
            'taux_sur_consommation' => ['required', 'numeric', 'min:0', 'max:100'],
            'seuil_sur_consommation' => ['required', 'numeric', 'min:0'],
            'location_compteur' => ['required', 'numeric', 'min:0'],
        ]);
    }
}
