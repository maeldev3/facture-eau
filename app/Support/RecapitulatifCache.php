<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Petite couche de cache pour le récapitulatif mensuel des consommations.
 *
 * On n'utilise volontairement PAS Cache::tags() : ce projet tourne par défaut
 * avec CACHE_STORE=database (cf. render.yaml, "pas besoin de Redis"), et le
 * driver database ne supporte pas les tags. On invalide donc chaque clé
 * précisément là où une facture/un paiement qui la concerne est modifié
 * (voir FactureController et PaiementController).
 */
class RecapitulatifCache
{
    protected const TTL = 300; // 5 min : assez pour absorber des rafraîchissements répétés d'un même écran

    public static function key(int $mois, int $annee, ?int $siteId): string
    {
        return "recapitulatif:{$mois}:{$annee}:".($siteId ?? 'all');
    }

    public static function remember(int $mois, int $annee, ?int $siteId, \Closure $callback)
    {
        return Cache::remember(self::key($mois, $annee, $siteId), self::TTL, $callback);
    }

    /** Oublie le cache pour ce (mois, annee, site). Pense aussi à invalider la vue "tous sites" (site_id = null) côté appelant si besoin. */
    public static function forget(int $mois, int $annee, ?int $siteId): void
    {
        Cache::forget(self::key($mois, $annee, $siteId));

        // La vue "tous sites confondus" agrège aussi ce site : on l'invalide systématiquement.
        if ($siteId !== null) {
            Cache::forget(self::key($mois, $annee, null));
        }
    }
}
