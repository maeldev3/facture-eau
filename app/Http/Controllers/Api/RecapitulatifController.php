<?php

namespace App\Http\Controllers\Api;

use App\Exports\RecapitulatifExport;
use App\Http\Controllers\Controller;
use App\Mail\RecapitulatifMail;
use App\Models\Facture;
use App\Models\User;
use App\Support\RecapitulatifCache;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Tableau récapitulatif de toutes les consommations et facturations des clients
 * (cf. OBJECTIFS_DU_PROJET : "un tableau récapitulatif de toutes les consommations
 * des clients doit en sortir" après l'établissement des factures).
 * La colonne STATUT est volontairement absente de l'export (cf. RETOUR SUR LE RECAPITULATIF).
 *
 * SÉCURITÉ : le résultat est mis en cache par (mois, année, site). Il est donc
 * ESSENTIEL de calculer le site effectif côté serveur (effectiveSiteId) et de ne
 * jamais faire confiance au ?site_id= envoyé par un utilisateur non-SuperAdmin :
 * sans cela, un agent du site A pourrait, en omettant site_id, se retrouver à
 * consulter (voire déclencher la mise en cache pour d'autres utilisateurs) le
 * récapitulatif "tous sites confondus" — la clé de cache "all" doit rester
 * strictement réservée au SuperAdmin.
 */
class RecapitulatifController extends Controller
{
    /** GET /api/recapitulatif?mois=&annee=&site_id=&per_page= */
    public function index(Request $request)
    {
        if ($reponse = $this->refuserSiUtilisateurSansSite($request)) {
            return $reponse;
        }

        $request->validate([
            'mois' => ['required', 'integer', 'between:1,12'],
            'annee' => ['required', 'integer', 'digits:4'],
            'site_id' => ['nullable', 'exists:sites,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $mois = (int) $request->mois;
        $annee = (int) $request->annee;
        $siteId = $this->effectiveSiteId($request);

        $payload = RecapitulatifCache::remember($mois, $annee, $siteId, function () use ($mois, $annee, $siteId) {
            $totaux = $this->query($mois, $annee, $siteId)
                ->reorder()
                ->selectRaw('COUNT(*) as nb, SUM(consommation) as consommation, SUM(consommation_ht) as ht, SUM(total_ttc) as ttc, SUM(montant_paye) as paye')
                ->first();

            $factures = $this->query($mois, $annee, $siteId)->get();

            return [
                'mois' => $mois,
                'annee' => $annee,
                'nombre_clients' => (int) $totaux->nb,
                'total_consommation' => round((float) $totaux->consommation, 3),
                'total_montant_ht' => round((float) $totaux->ht, 2),
                'total_ttc' => round((float) $totaux->ttc, 2),
                'total_paye' => round((float) $totaux->paye, 2),
                'lignes' => $factures->map(static fn (Facture $f) => [
                    'client' => $f->client->nom_complet,
                    'ref_client' => $f->client->ref_client,
                    'code_client' => $f->client->code_client,
                    'site' => $f->site->nom,
                    'categorie' => $f->categorie,
                    'ancien_index' => (float) $f->ancien_index,
                    'nouvel_index' => (float) $f->nouvel_index,
                    'consommation' => (float) $f->consommation,
                    'montant_ht' => (float) $f->consommation_ht,
                    'total_ttc' => (float) $f->total_ttc,
                    'montant_paye' => (float) $f->montant_paye,
                ])->values(),
            ];
        });

        if ($request->filled('per_page')) {
            $perPage = $request->integer('per_page', 50);
            $page = $request->integer('page', 1);
            $slice = collect($payload['lignes'])->forPage($page, $perPage)->values();

            $payload['total_lignes'] = $payload['nombre_clients'];
            $payload['lignes'] = $slice;
            $payload['page'] = $page;
            $payload['per_page'] = $perPage;
        }

        return response()->json($payload);
    }

    /** GET /api/recapitulatif/export */
    public function export(Request $request)
    {
        if ($reponse = $this->refuserSiUtilisateurSansSite($request)) {
            return $reponse;
        }

        $request->validate([
            'mois' => ['required', 'integer', 'between:1,12'],
            'annee' => ['required', 'integer', 'digits:4'],
            'site_id' => ['nullable', 'exists:sites,id'],
        ]);

        return Excel::download(
            new RecapitulatifExport($request->mois, $request->annee, $this->effectiveSiteId($request)),
            "recapitulatif_{$request->mois}_{$request->annee}.xlsx"
        );
    }

    /** GET /api/recapitulatif/pdf */
    public function pdf(Request $request)
    {
        if ($reponse = $this->refuserSiUtilisateurSansSite($request)) {
            return $reponse;
        }

        $request->validate([
            'mois' => ['required', 'integer', 'between:1,12'],
            'annee' => ['required', 'integer', 'digits:4'],
            'site_id' => ['nullable', 'exists:sites,id'],
        ]);

        $factures = $this->query((int) $request->mois, (int) $request->annee, $this->effectiveSiteId($request))->get();
        $pdf = Pdf::loadView('pdf.recapitulatif', [
            'factures' => $factures,
            'mois' => $request->mois,
            'annee' => $request->annee,
        ]);

        return $pdf->stream("recapitulatif_{$request->mois}_{$request->annee}.pdf");
    }

    /** POST /api/recapitulatif/envoyer-email  { email, mois, annee, site_id? } */
    public function envoyerEmail(Request $request)
    {
        if ($reponse = $this->refuserSiUtilisateurSansSite($request)) {
            return $reponse;
        }

        $request->validate([
            'email' => ['required', 'email'],
            'mois' => ['required', 'integer', 'between:1,12'],
            'annee' => ['required', 'integer', 'digits:4'],
            'site_id' => ['nullable', 'exists:sites,id'],
        ]);

        Mail::to($request->email)->queue(
            new RecapitulatifMail((int) $request->mois, (int) $request->annee, $this->effectiveSiteId($request))
        );

        return response()->json(['message' => 'Récapitulatif mis en file d\'envoi vers '.$request->email]);
    }

    /**
     * Détermine le site sur lequel filtrer le récapitulatif, sans jamais faire
     * confiance au ?site_id= envoyé par un utilisateur non-SuperAdmin :
     *  - SuperAdmin : le site_id demandé (ou null = tous sites confondus).
     *  - Autre rôle : toujours SON site (le paramètre envoyé est ignoré).
     */
    protected function effectiveSiteId(Request $request): ?int
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return $request->site_id ? (int) $request->site_id : null;
        }

        return $user->site_id;
    }

    /**
     * Un utilisateur non-SuperAdmin sans site_id assigné est un cas limite
     * (compte mal configuré) : on refuse explicitement plutôt que de laisser
     * effectiveSiteId() renvoyer null pour lui, ce qui produirait la MÊME clé
     * de cache que la vue "tous sites" réservée au SuperAdmin (recapitulatif:
     * mois:annee:all) et risquerait un renvoi croisé de données entre les deux.
     */
    protected function refuserSiUtilisateurSansSite(Request $request)
    {
        $user = $request->user();

        if (! $user->isSuperAdmin() && ! $user->site_id) {
            return response()->json(['message' => 'Aucun site associé à votre compte.'], 403);
        }

        return null;
    }

    protected function query(int $mois, int $annee, ?int $siteId)
    {
        // Facture::with(...) porte déjà le scope global d'isolation par site
        // (BelongsToOwnSite) ; on ajoute ici le filtre explicite sur le site
        // effectif calculé par effectiveSiteId(), qui est la SEULE source de
        // vérité utilisée pour la clé de cache — les deux doivent donc rester
        // cohérents (jamais renvoyer une donnée qui ne serait pas déjà permise
        // par le scope global).
        return Facture::with(['client', 'site'])
            ->where('mois', $mois)
            ->where('annee', $annee)
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
            ->orderBy('site_id')
            ->orderBy('client_id');
    }
}
