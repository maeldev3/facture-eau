<?php

namespace App\Models\Concerns;

use App\Models\Scopes\OwnSiteRecordScope;

/**
 * À utiliser uniquement sur le modèle Site (comparaison sur `id`, voir OwnSiteRecordScope).
 */
trait IsOwnSiteRecord
{
    protected static function bootIsOwnSiteRecord(): void
    {
        static::addGlobalScope(new OwnSiteRecordScope());
    }
}
