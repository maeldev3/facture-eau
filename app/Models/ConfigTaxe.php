<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class ConfigTaxe extends Model
{
    use HasFactory;

    protected $table = 'config_taxes';

    protected $fillable = [
        'site_id', 'taux_renouvellement', 'taux_assainissement',
        'taux_branchement_social', 'taux_taxe_communale', 'taux_compte_commun',
        'taux_sur_consommation', 'seuil_sur_consommation', 'location_compteur',
    ];

    /** Durée de cache (secondes) : config quasi statique, ne bouge que via un formulaire admin. */
    protected const CACHE_TTL = 3600;

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Retourne la config applicable à un site (spécifique si elle existe, sinon globale, sinon défauts).
     *
     * Mise en cache car cette méthode est appelée à CHAQUE calcul de facture
     * (donc potentiellement des centaines de fois lors d'une génération en lot),
     * pour une donnée qui ne change quasiment jamais.
     */
    public static function pour(?int $siteId): self
    {
        $cacheKey = "config_taxe:".($siteId ?? 'global');

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($siteId) {
            if ($siteId) {
                $specifique = static::where('site_id', $siteId)->first();
                if ($specifique) {
                    return $specifique;
                }
            }

            return static::whereNull('site_id')->first() ?? new self();
        });
    }

    /**
     * À appeler après toute création/modification de config_taxes pour éviter
     * de servir des taux périmés depuis le cache.
     */
    public static function oublierCache(?int $siteId = null): void
    {
        // On oublie systématiquement la clé "globale" (site_id = null), car une
        // config spécifique supprimée doit re-basculer les sites concernés dessus,
        // et on oublie aussi la clé du site concerné le cas échéant.
        Cache::forget('config_taxe:global');

        if ($siteId) {
            Cache::forget("config_taxe:{$siteId}");
        }
    }
}
