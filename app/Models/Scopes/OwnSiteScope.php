<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Isole chaque utilisateur aux enregistrements de SON site (colonne site_id).
 *
 * Règles :
 *  - Un SuperAdmin n'est jamais restreint : il voit toutes les données, tous sites confondus.
 *  - Un utilisateur "normal" (admin de site, agent, lecteur) ne voit que les lignes dont
 *    site_id correspond à SON site_id.
 *  - Un utilisateur authentifié mais sans site_id (cas limite, ex. compte mal configuré)
 *    ne voit RIEN : on refuse par défaut ("fail closed") plutôt que de risquer une fuite.
 *  - Aucun utilisateur authentifié (commande artisan, job de queue, seeder...) : on
 *    n'applique aucune restriction, car ce code s'exécute côté serveur, hors contexte HTTP,
 *    et est considéré de confiance (ex. génération de factures en tâche de fond).
 *
 * Ce scope s'applique automatiquement à TOUTES les requêtes Eloquent du modèle concerné,
 * y compris la résolution implicite des paramètres de route (Route Model Binding).
 * Concrètement : `public function show(Facture $facture)` renverra une 404 tout seul si
 * la facture appartient à un autre site, sans le moindre `if` à écrire dans le contrôleur.
 */
class OwnSiteScope implements Scope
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

        $column = $model->getTable().'.site_id';

        if ($user->site_id) {
            $builder->where($column, $user->site_id);
        } else {
            // Utilisateur sans site assigné : aucune donnée ne lui appartient.
            $builder->whereRaw('1 = 0');
        }
    }
}
