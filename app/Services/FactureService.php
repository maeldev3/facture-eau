<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ConfigTaxe;
use App\Models\Facture;
use App\Models\Releve;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Calcule et génère les factures d'eau selon les règles du cahier des charges :
 *
 *  A = Consommation (m3) = Nouvel Index - Ancien Index
 *  B = Prix unitaire (Ar/m3) selon le site + catégorie (BP/BS)
 *  C = A * B                                  -> Consommation hors taxe
 *  E = C * taux_renouvellement                -> Redevance fond de renouvellement
 *  G = C * taux_assainissement                -> Redevance assainissement eaux usées
 *  I = C * taux_branchement_social             -> Redevance branchement social
 *  K = C * taux_taxe_communale                 -> Taxe et surtaxe communale (clients solvables)
 *  Compte commun = C * taux_compte_commun      -> uniquement clients solvables (NB cahier des charges)
 *  L = Location compteur (montant fixe)
 *  M = 20% si A > seuil (10 m3) ET catégorie = BP, sinon 0% (BS jamais en sur-consommation)
 *  N = Surplus = A - seuil (si M appliqué)
 *  O = N * B * taux_sur_consommation           -> Montant sur-consommation
 *  TOTAL TTC = C + E + G + I + K + CompteCommun + L + O
 */
class FactureService
{
    /**
     * Calcule tous les montants d'une facture sans la persister.
     * Retourne un tableau prêt à être passé à Facture::create().
     */
    public function calculer(Client $client, float $ancienIndex, float $nouvelIndex, ?ConfigTaxe $config = null): array
    {
        if ($nouvelIndex < $ancienIndex) {
            throw new InvalidArgumentException('Le nouvel index ne peut pas être inférieur à l\'ancien index.');
        }

        $config ??= ConfigTaxe::pour($client->site_id);
        $site = $client->site;

        $prixUnitaire = $site->tarifPour($client->categorie);
        $consommation = round($nouvelIndex - $ancienIndex, 3);

        $consommationHt = round($consommation * $prixUnitaire, 2);

        $tauxRenouv = (float) $config->taux_renouvellement;
        $tauxAssain = (float) $config->taux_assainissement;
        $tauxBranchSocial = (float) $config->taux_branchement_social;
        $tauxCommunale = (float) $config->taux_taxe_communale;
        $tauxCompteCommun = (float) $config->taux_compte_commun;
        $tauxSurConso = (float) $config->taux_sur_consommation;
        $seuilSurConso = (float) $config->seuil_sur_consommation;
        $locationCompteur = (float) $config->location_compteur;

        $redevanceRenouv = round($consommationHt * $tauxRenouv / 100, 2);
        $redevanceAssain = round($consommationHt * $tauxAssain / 100, 2);
        $redevanceBranchSocial = round($consommationHt * $tauxBranchSocial / 100, 2);

        // Taxe communale et compte commun uniquement pour les clients solvables (cf. NB cahier des charges)
        $taxeCommunale = $client->is_solvable ? round($consommationHt * $tauxCommunale / 100, 2) : 0.0;
        $compteCommun = $client->is_solvable ? round($consommationHt * $tauxCompteCommun / 100, 2) : 0.0;

        // Sur-consommation : 20% de surtaxe sur le surplus, uniquement pour les BP au-delà du seuil
        $surConsoQte = 0.0;
        $surConsoMontant = 0.0;
        if ($client->categorie === 'BP' && $consommation > $seuilSurConso) {
            $surConsoQte = round($consommation - $seuilSurConso, 3);
            $surConsoMontant = round($surConsoQte * $prixUnitaire * $tauxSurConso / 100, 2);
        }

        $totalTtc = round(
            $consommationHt
            + $redevanceRenouv
            + $redevanceAssain
            + $redevanceBranchSocial
            + $taxeCommunale
            + $compteCommun
            + $locationCompteur
            + $surConsoMontant,
            2
        );

        return [
            'ancien_index' => $ancienIndex,
            'nouvel_index' => $nouvelIndex,
            'consommation' => $consommation,
            'prix_unitaire' => $prixUnitaire,
            'categorie' => $client->categorie,
            'consommation_ht' => $consommationHt,
            'redevance_renouvellement' => $redevanceRenouv,
            'redevance_assainissement' => $redevanceAssain,
            'redevance_branchement_social' => $redevanceBranchSocial,
            'taxe_communale' => $taxeCommunale,
            'compte_commun' => $compteCommun,
            'location_compteur' => $locationCompteur,
            'sur_consommation_qte' => $surConsoQte,
            'sur_consommation_montant' => $surConsoMontant,
            'total_ttc' => $totalTtc,
            'montant_paye' => 0,
            'taux_renouvellement' => $tauxRenouv,
            'taux_assainissement' => $tauxAssain,
            'taux_branchement_social' => $tauxBranchSocial,
            'taux_taxe_communale' => $tauxCommunale,
            'taux_compte_commun' => $tauxCompteCommun,
            'taux_sur_consommation' => $tauxSurConso,
        ];
    }

    /**
     * Génère (ou régénère) la facture d'un client pour un relevé donné.
     * Le nouvel index du relevé devient automatiquement l'ancien index du mois suivant
     * (géré nativement car chaque Releve stocke son propre ancien_index/nouvel_index).
     *
     * $config et $numero peuvent être pré-calculés par l'appelant (voir genererEnLot)
     * pour éviter de refaire une requête ConfigTaxe/COUNT(*) à chaque itération
     * d'une boucle de génération en lot.
     */
    public function genererDepuisReleve(
        Releve $releve,
        ?\App\Models\User $agent = null,
        ?ConfigTaxe $config = null,
        ?string $numero = null
    ): Facture {
        return DB::transaction(function () use ($releve, $agent, $config, $numero) {
            $client = $releve->client;
            $config ??= ConfigTaxe::pour($releve->site_id);

            $donnees = $this->calculer($client, (float) $releve->ancien_index, (float) $releve->nouvel_index, $config);

            $donnees['numero_facture'] = $numero ?? $this->genererNumero();
            $donnees['client_id'] = $client->id;
            $donnees['releve_id'] = $releve->id;
            $donnees['site_id'] = $releve->site_id;
            $donnees['mois'] = $releve->mois;
            $donnees['annee'] = $releve->annee;
            $donnees['date_facture'] = now()->toDateString();
            $donnees['date_echeance'] = now()->addDays(20)->toDateString();
            $donnees['statut'] = 'non_payee';
            $donnees['agent_id'] = $agent?->id;

            return Facture::updateOrCreate(
                ['client_id' => $client->id, 'mois' => $releve->mois, 'annee' => $releve->annee],
                $donnees
            );
        });
    }

    /** Prépare l'ancien index d'un client pour un mois donné à partir de son dernier relevé. */
    public function ancienIndexParDefaut(Client $client): float
    {
        $dernier = $client->dernierReleve();

        return $dernier ? (float) $dernier->nouvel_index : 0.0;
    }

    /**
     * Génère un numéro de facture unique pour l'année en cours.
     * $sequence peut être fournie (voir prochaineSequence()) pour éviter un
     * COUNT(*) à chaque appel lors d'une génération en lot.
     */
    public function genererNumero(?int $sequence = null): string
    {
        $annee = now()->format('Y');
        $sequence ??= $this->prochaineSequence((int) $annee);

        return sprintf('FAC-%s-%05d', $annee, $sequence);
    }

    /**
     * Calcule le numéro de séquence suivant pour une année donnée, en utilisant
     * un intervalle de dates (sargable, utilise l'index sur created_at) plutôt
     * que whereYear() qui empêche l'utilisation de l'index sur la plupart des SGBD.
     *
     * Protégé par un verrou de cache pour éviter deux numéros identiques en cas
     * de requêtes concurrentes (double-clic, deux agents en simultané, etc.).
     */
    public function prochaineSequence(int $annee): int
    {
        return Cache::lock("facture_sequence:{$annee}", 10)->block(5, function () use ($annee) {
            $debut = "{$annee}-01-01 00:00:00";
            $fin = ($annee + 1).'-01-01 00:00:00';

            // La numérotation est UNIQUE et GLOBALE (tous sites confondus) : on
            // désactive volontairement le scope d'isolation par site (OwnSiteScope),
            // sinon deux sites généreraient chacun leur propre "FAC-AAAA-00001" en
            // parallèle, ce qui casserait l'unicité du numéro de facture.
            return Facture::withoutGlobalScope(\App\Models\Scopes\OwnSiteScope::class)
                ->whereBetween('created_at', [$debut, $fin])
                ->count() + 1;
        });
    }
}
