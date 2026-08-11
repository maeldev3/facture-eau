<?php

namespace App\Models\Concerns;

use App\Models\Scopes\OwnSiteScope;

/**
 * À utiliser sur tout modèle possédant une colonne `site_id` qui doit être
 * invisible aux utilisateurs des autres sites (Client, Releve, Facture, User).
 *
 * Pour une requête volontairement "globale" côté serveur (ex. numérotation
 * séquentielle des factures, toutes tenues confondues), utiliser :
 *   Modele::withoutGlobalScope(OwnSiteScope::class)->...
 */
trait BelongsToOwnSite
{
    protected static function bootBelongsToOwnSite(): void
    {
        static::addGlobalScope(new OwnSiteScope());
    }
}
