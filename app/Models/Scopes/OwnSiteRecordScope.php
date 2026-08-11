<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Variante de OwnSiteScope pour le modèle Site lui-même : ici on compare
 * directement la clé primaire (id) au site_id de l'utilisateur, puisqu'un
 * Site n'a pas de colonne site_id (il EST le site).
 *
 * Mêmes règles que OwnSiteScope : SuperAdmin = accès total, utilisateur
 * "normal" = uniquement son propre site, pas de site assigné = rien.
 */
class OwnSiteRecordScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        if ($user->isSuperAdmin()) {
            return;
        }

        $column = $model->getTable().'.id';

        if ($user->site_id) {
            $builder->where($column, $user->site_id);
        } else {
            $builder->whereRaw('1 = 0');
        }
    }
}
