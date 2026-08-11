<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwnSite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sécurité : filtré par site via BelongsToOwnSite (voir Client.php pour le détail).
 *
 * ATTENTION : toute requête interne qui doit rester GLOBALE (ex. numérotation
 * séquentielle des factures dans FactureService::prochaineSequence) doit
 * explicitement désactiver ce scope avec
 * `Facture::withoutGlobalScope(\App\Models\Scopes\OwnSiteScope::class)`,
 * sinon deux sites différents généreraient le même numéro de facture.
 */
class Facture extends Model
{
    use BelongsToOwnSite, HasFactory;

    protected $fillable = [
        'numero_facture', 'client_id', 'releve_id', 'site_id', 'mois', 'annee',
        'ancien_index', 'nouvel_index', 'consommation', 'prix_unitaire', 'categorie',
        'consommation_ht', 'redevance_renouvellement', 'redevance_assainissement',
        'redevance_branchement_social', 'taxe_communale', 'compte_commun',
        'location_compteur', 'sur_consommation_qte', 'sur_consommation_montant',
        'total_ttc', 'montant_paye',
        'taux_renouvellement', 'taux_assainissement', 'taux_branchement_social',
        'taux_taxe_communale', 'taux_compte_commun', 'taux_sur_consommation',
        'date_facture', 'date_echeance', 'statut', 'agent_id',
    ];

    protected $casts = [
        'date_facture' => 'date',
        'date_echeance' => 'date',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function releve(): BelongsTo
    {
        return $this->belongsTo(Releve::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    public function getResteAPayerAttribute(): float
    {
        return round((float) $this->total_ttc - (float) $this->montant_paye, 2);
    }
}
